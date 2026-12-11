<?php

namespace App\Services;

use App\Models\SystemBackup;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\StorageModeResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

class DatabaseBackupService
{
    /**
     * Run a backup (database or files) and persist its history record.
     * Ejecuta un respaldo (BD o archivos) y guarda su historial.
     */
    public function run(string $origin = 'manual', ?User $user = null, string $type = 'database'): SystemBackup
    {
        $disks = $this->targetDisksForType($type);
        $primary = null;

        foreach ($disks as $diskName) {
            $primary = $this->runOnDisk($diskName, $origin, $user, $type);
        }

        return $primary ?? throw new RuntimeException('No backup disk configured. | No hay disco de respaldo configurado.');
    }

    /**
     * @return array<int, string>
     */
    public function targetDisksForType(string $type): array
    {
        $mode = $type === 'database'
            ? StorageModeResolver::dbBackupsMode()
            : StorageModeResolver::fileBackupsMode();

        return match ($mode) {
            StorageModeResolver::MODE_B2 => ['b2_backups'],
            StorageModeResolver::MODE_BOTH => ['backup', 'b2_backups'],
            default => [$this->diskName()],
        };
    }

    private function runOnDisk(string $diskName, string $origin, ?User $user, string $type): SystemBackup
    {
        $fileName = $this->fileName($type);
        $path = $this->storagePath($type, $fileName);
        $tempPath = $this->tempPath($fileName);

        $record = SystemBackup::query()->create([
            'name' => $fileName,
            'type' => $type,
            'disk' => $diskName,
            'path' => $path,
            'size_bytes' => 0,
            'origin' => $origin,
            'status' => 'failed',
            'error_message' => null,
            'user_id' => $user?->id,
        ]);

        try {
            match ($type) {
                'database' => $this->dumpDatabaseToZip($tempPath),
                'files_private' => $this->dumpFilesToZip($tempPath, 'private'),
                'files_public' => $this->dumpFilesToZip($tempPath, 'public'),
                default => throw new RuntimeException('Invalid backup type. | Tipo de respaldo no v?lido.'),
            };

            $size = is_file($tempPath) ? (int) filesize($tempPath) : 0;
            if ($size <= 0) {
                throw new RuntimeException('Backup file is empty. | El archivo de respaldo est? vac?o.');
            }

            $stored = Storage::disk($diskName)->put($path, fopen($tempPath, 'rb'));
            if (! $stored) {
                throw new RuntimeException('Could not store backup on disk. | No se pudo guardar el respaldo en el disco.');
            }

            $record->forceFill([
                'size_bytes' => $size,
                'status' => 'completed',
                'error_message' => null,
            ])->save();

            $this->applyRetention($diskName, $type);

            return $record;
        } catch (\Throwable $e) {
            $record->forceFill([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ])->save();

            throw $e;
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    /**
     * Apply retention policy by deleting oldest completed backups over limit.
     * Aplica retención eliminando respaldos completados más antiguos del límite.
     */
    public function applyRetention(?string $diskName = null, ?string $type = null): void
    {
        $limit = max(1, (int) SystemSetting::get('backup_retention_count', '15'));
        $diskName = $diskName ?? $this->diskName();

        $query = SystemBackup::query()
            ->where('disk', $diskName)
            ->where('status', 'completed');

        if ($type !== null) {
            $query->where('type', $type);
        }

        $oldBackups = $query
            ->latest('created_at')
            ->latest('id')
            ->skip($limit)
            ->take(500)
            ->get();

        foreach ($oldBackups as $backup) {
            try {
                if (Storage::disk($backup->disk)->exists($backup->path)) {
                    Storage::disk($backup->disk)->delete($backup->path);
                }
            } catch (\Throwable) {
                // EN: Ignore remote delete failures; DB record is still removed.
                // ES: Ignora fallos de borrado remoto; el registro se elimina igual.
            }

            // EN: Retention is a permanent cleanup of old completed backups (not the user trash flow).
            // ES: La retenci?n es limpieza permanente de respaldos viejos (no el flujo de papelera).
            $backup->forceDelete();
        }
    }

    public function diskName(): string
    {
        $explicit = filter_var(SystemSetting::get('backup_disk_explicit', 'false'), FILTER_VALIDATE_BOOLEAN);
        $configuredDefault = (string) config('backup.disk', env('BACKUPS_DISK', env('BACKUP_DISK', 'local')));
        $disk = $explicit
            ? (string) (SystemSetting::get('backup_disk', $configuredDefault) ?: $configuredDefault)
            : $configuredDefault;

        $disk = $disk !== '' ? $disk : 'local';

        // EN: Map logical "local" to the Laravel disk name used for backups.
        // ES: Mapea "local" l?gico al nombre de disco Laravel usado para respaldos.
        if ($disk === 'local') {
            return 'backup';
        }

        // EN: Backward compat for legacy "b2" backup disk name.
        // ES: Compatibilidad hacia atr?s para nombre legado "b2" de respaldos.
        if ($disk === 'b2') {
            return 'b2_backups';
        }

        return $disk;
    }

    /**
     * EN: Logical disk preference for UI/env (local|b2_backups).
     * ES: Preferencia l?gica de disco para UI/env (local|b2_backups).
     */
    public function diskPreference(): string
    {
        $explicit = filter_var(SystemSetting::get('backup_disk_explicit', 'false'), FILTER_VALIDATE_BOOLEAN);
        $configuredDefault = (string) config('backup.disk', env('BACKUPS_DISK', env('BACKUP_DISK', 'local')));
        $disk = $explicit
            ? (string) (SystemSetting::get('backup_disk', $configuredDefault) ?: $configuredDefault)
            : $configuredDefault;

        return match ($disk) {
            'backup', 'local' => 'local',
            'b2', 'b2_backups' => 'b2_backups',
            default => $disk,
        };
    }

    public static function isLocalDisk(string $disk): bool
    {
        return in_array($disk, ['local', 'backup'], true);
    }

    public static function isBackupsCloudDisk(string $disk): bool
    {
        return in_array($disk, ['b2', 'b2_backups'], true);
    }

    public function fileName(string $type = 'database'): string
    {
        $prefix = (string) config('backup.backup.name', env('BACKUP_NAME', config('app.name', 'upel')));
        $slug = str($prefix)->slug('-')->toString();
        $stamp = now()->format('Y-m-d-His');

        return match ($type) {
            'files_private' => $slug.'-files-private-'.$stamp.'.zip',
            'files_public' => $slug.'-files-public-'.$stamp.'.zip',
            default => $slug.'-db-'.$stamp.'.zip',
        };
    }

    public function storagePath(string $type, string $fileName): string
    {
        return match ($type) {
            'files_private' => 'backup/archivos/private/'.$fileName,
            'files_public' => 'backup/archivos/public/'.$fileName,
            default => 'backup/database/'.$fileName,
        };
    }

    private function tempPath(string $fileName): string
    {
        $dir = storage_path('app/backup');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        return $dir.DIRECTORY_SEPARATOR.'.tmp-'.$fileName;
    }

    private function dumpDatabaseToZip(string $zipPath): void
    {
        $connection = (string) config('database.default');
        $driver = $this->normalizeDriver((string) config("database.connections.{$connection}.driver", $connection));
        $dumpName = $driver === 'sqlite' ? 'database.sqlite' : 'database.sql';
        $tempDump = $zipPath.'.'.$dumpName;

        try {
            // EN: Route dump strategy by driver. | ES: Selecciona estrategia de volcado por motor.
            match ($driver) {
                'sqlite' => $this->dumpSqlite($tempDump),
                'mysql', 'mariadb' => $this->dumpMysql($tempDump),
                'pgsql' => $this->dumpPgsql($tempDump),
                'sqlsrv' => $this->dumpSqlServer($tempDump),
                default => $this->dumpGenericSql($tempDump),
            };

            $this->zipFiles($zipPath, [$tempDump => $dumpName]);
        } finally {
            if (is_file($tempDump)) {
                @unlink($tempDump);
            }
        }
    }

    private function normalizeDriver(string $driver): string
    {
        return match (strtolower($driver)) {
            'mysql', 'mariadb', 'pgsql', 'sqlite', 'sqlsrv' => strtolower($driver),
            default => strtolower($driver),
        };
    }

    public static function driverLabel(string $driver): string
    {
        return match (strtolower($driver)) {
            'mysql' => 'MySQL',
            'mariadb' => 'MariaDB',
            'pgsql' => 'PostgreSQL',
            'sqlite' => 'SQLite',
            'sqlsrv' => 'SQL Server',
            default => strtoupper($driver),
        };
    }

    private function dumpFilesToZip(string $zipPath, string $scope): void
    {
        [$sourceDiskName, $sourcePrefix] = $this->sourceForFiles($scope);
        $source = Storage::disk($sourceDiskName);
        $files = $sourcePrefix === '' ? $source->allFiles() : $source->allFiles($sourcePrefix);

        $zip = new ZipArchive;
        $opened = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($opened !== true) {
            throw new RuntimeException('Unable to create ZIP file. | No se pudo crear el archivo ZIP.');
        }

        $added = 0;
        try {
            foreach ($files as $file) {
                // EN: Skip backup folders and junk files from file archives.
                // ES: Omitir carpetas de respaldos y archivos residuales en los ZIP.
                $normalized = ltrim(str_replace('\\', '/', $file), '/');
                $baseName = basename($normalized);
                if (
                    str_starts_with($normalized, 'backup/')
                    || str_starts_with($normalized, 'backups/')
                    || $baseName === '.gitignore'
                    || $baseName === '.DS_Store'
                ) {
                    continue;
                }

                $content = $source->get($file);
                $relative = $sourcePrefix !== '' ? ltrim(substr($normalized, strlen($sourcePrefix)), '/') : $normalized;
                $zip->addFromString($relative !== '' ? $relative : basename($normalized), $content);
                $added++;
            }

            // EN: Keep empty backup valid with a manifest.
            // ES: Mantiene válido un respaldo vacío con un manifiesto.
            $zip->addFromString('_backup_manifest.json', json_encode([
                'scope' => $scope,
                'generated_at' => now()->toIso8601String(),
                'files_count' => $added,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } finally {
            $zip->close();
        }
    }

    /**
     * EN: Sync DB backup records with the real storage contents (bidirectional).
     * ES: Sincroniza registros de respaldos con el contenido real del almacenamiento (bidireccional).
     *
     * @return array{scanned:int, imported:int, marked_missing:int}
     */
    public function syncWithStorage(?string $type = null): array
    {
        $disks = match ($type) {
            'database' => StorageModeResolver::backupWriteDisks('database'),
            'files_private', 'files_public', 'files' => StorageModeResolver::backupWriteDisks('files_private'),
            default => array_values(array_unique(array_merge(
                StorageModeResolver::backupWriteDisks('database'),
                StorageModeResolver::backupWriteDisks('files_private'),
            ))),
        };

        // EN: Ensure we also scan legacy configured disk.
        // ES: Asegura escanear tambi?n el disco legado configurado.
        $disks[] = $this->diskName();
        $disks = array_values(array_unique($disks));

        $totals = ['scanned' => 0, 'imported' => 0, 'marked_missing' => 0];
        foreach ($disks as $diskName) {
            $result = $this->syncWithStorageOnDisk($diskName, $type);
            $totals['scanned'] += $result['scanned'];
            $totals['imported'] += $result['imported'];
            $totals['marked_missing'] += $result['marked_missing'];
        }

        return $totals;
    }

    /**
     * @return array{scanned:int, imported:int, marked_missing:int}
     */
    private function syncWithStorageOnDisk(string $diskName, ?string $type = null): array
    {
        $disk = Storage::disk($diskName);
        $prefixes = $this->syncPrefixes($type);

        $files = [];
        foreach ($prefixes as $prefix) {
            foreach ($disk->allFiles($prefix) as $file) {
                $normalized = ltrim(str_replace('\\', '/', $file), '/');
                if (str_ends_with(strtolower($normalized), '.zip')) {
                    $files[$normalized] = true;
                }
            }
        }

        $scanned = count($files);
        $imported = 0;
        $markedMissing = 0;

        $knownPaths = SystemBackup::query()
            ->withTrashed()
            ->where('disk', $diskName)
            ->pluck('path')
            ->all();
        $known = array_fill_keys(array_map(static fn ($p) => ltrim(str_replace('\\', '/', (string) $p), '/'), $knownPaths), true);

        foreach (array_keys($files) as $path) {
            if (isset($known[$path])) {
                continue;
            }

            $detectedType = $this->detectTypeFromPath($path);
            if ($detectedType === null) {
                continue;
            }
            if (! $this->typeMatchesFilter($detectedType, $type)) {
                continue;
            }

            $size = 0;
            try {
                $size = (int) $disk->size($path);
            } catch (\Throwable) {
                $size = 0;
            }

            SystemBackup::query()->create([
                'name' => basename($path),
                'type' => $detectedType,
                'disk' => $diskName,
                'path' => $path,
                'size_bytes' => $size,
                'origin' => 'automatic',
                'status' => 'completed',
                'error_message' => null,
                'user_id' => null,
            ]);
            $imported++;
        }

        // EN: Reconcile active records: mark missing files and restore files that reappeared.
        // ES: Concilia registros activos: marca archivos faltantes y restaura los que reaparecieron.
        $active = SystemBackup::query()
            ->where('disk', $diskName)
            ->whereIn('status', ['completed', 'missing'])
            ->when($type !== null, function ($q) use ($type) {
                if ($type === 'files') {
                    $q->whereIn('type', ['files_private', 'files_public']);
                } else {
                    $q->where('type', $type);
                }
            })
            ->get();

        foreach ($active as $backup) {
            $path = ltrim(str_replace('\\', '/', (string) $backup->path), '/');
            $exists = isset($files[$path]);

            if (! $exists) {
                try {
                    $exists = $disk->exists($backup->path);
                } catch (\Throwable) {
                    $exists = false;
                }
            }

            if (! $exists && $backup->status !== 'missing') {
                $backup->forceFill([
                    'status' => 'missing',
                    'error_message' => 'Archivo físico no encontrado en almacenamiento durante la sincronización.',
                ])->save();
                $markedMissing++;
            }

            if ($exists && $backup->status === 'missing') {
                $backup->forceFill([
                    'status' => 'completed',
                    'error_message' => null,
                ])->save();
            }
        }

        return [
            'scanned' => $scanned,
            'imported' => $imported,
            'marked_missing' => $markedMissing,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function syncPrefixes(?string $type): array
    {
        return match ($type) {
            'database' => ['backup/database'],
            'files_private' => ['backup/archivos/private'],
            'files_public' => ['backup/archivos/public'],
            'files' => ['backup/archivos/private', 'backup/archivos/public'],
            default => ['backup/database', 'backup/archivos/private', 'backup/archivos/public'],
        };
    }

    private function detectTypeFromPath(string $path): ?string
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        return match (true) {
            str_starts_with($normalized, 'backup/database/') => 'database',
            str_starts_with($normalized, 'backup/archivos/private/') => 'files_private',
            str_starts_with($normalized, 'backup/archivos/public/') => 'files_public',
            default => null,
        };
    }

    /**
     * EN: Check whether a detected backup type matches the requested sync filter.
     * ES: Verifica si un tipo detectado coincide con el filtro de sincronización solicitado.
     */
    private function typeMatchesFilter(string $detectedType, ?string $type): bool
    {
        if ($type === null) {
            return true;
        }

        if ($type === 'files') {
            return in_array($detectedType, ['files_private', 'files_public'], true);
        }

        return $detectedType === $type;
    }

    /**
     * @return array{0:string,1:string}
     */
    private function sourceForFiles(string $scope): array
    {
        $mode = StorageModeResolver::documentsMode();

        if ($scope === 'public') {
            // EN: In B2 mode public files live under "public/" prefix in the documents bucket.
            // ES: En modo B2 los archivos públicos viven bajo el prefijo "public/" en el bucket documental.
            if ($mode === StorageModeResolver::MODE_B2) {
                return ['b2_documents', 'public'];
            }

            return [(string) config('filesystems.documents_public_disk', 'public'), ''];
        }

        // EN: In B2 mode private files live under "private/" prefix in the documents bucket.
        // ES: En modo B2 los archivos privados viven bajo el prefijo "private/" en el bucket documental.
        if ($mode === StorageModeResolver::MODE_B2) {
            return ['b2_documents', 'private'];
        }

        // EN: local/both read from local disk root (local keeps local-style paths).
        // ES: local/ambos leen desde la raíz del disco local (local conserva rutas estilo local).
        return ['local', ''];
    }

    /**
     * @param  array<string, string>  $files
     */
    private function zipFiles(string $zipPath, array $files): void
    {
        $zip = new ZipArchive;
        $opened = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($opened !== true) {
            throw new RuntimeException('Unable to create ZIP file. | No se pudo crear el archivo ZIP.');
        }

        try {
            foreach ($files as $source => $name) {
                $zip->addFile($source, $name);
            }
        } finally {
            $zip->close();
        }
    }

    private function dumpSqlite(string $tempPath): void
    {
        $connectionName = config('database.default');
        $database = (string) config("database.connections.{$connectionName}.database", '');

        if ($database !== '' && $database !== ':memory:' && is_file($database)) {
            $tempSqlite = $tempPath.'.tmp.sqlite';
            try {
                $pdo = DB::connection($connectionName)->getPdo();
                $pdo->exec("VACUUM INTO '".$this->escapeSqlitePath($tempSqlite)."'");
                copy($tempSqlite, $tempPath);

                return;
            } catch (\Throwable) {
                // fallback to PDO SQL dump below
            } finally {
                if (is_file($tempSqlite)) {
                    @unlink($tempSqlite);
                }
            }
        }

        $this->dumpSqliteViaPdo($tempPath, (string) $connectionName);
    }

    private function dumpSqliteViaPdo(string $tempPath, string $connectionName): void
    {
        $pdo = DB::connection($connectionName)->getPdo();
        $fh = fopen($tempPath, 'wb');
        if ($fh === false) {
            throw new RuntimeException('Unable to create SQLite backup. | No se pudo crear respaldo SQLite.');
        }

        try {
            fwrite($fh, "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n");
            $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
                ->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($tables as $table) {
                $name = (string) $table['name'];
                $sql = (string) ($table['sql'] ?? '');
                if ($name === '' || $sql === '') {
                    continue;
                }
                fwrite($fh, "DROP TABLE IF EXISTS \"{$name}\";\n{$sql};\n");
                $rows = $pdo->query('SELECT * FROM "'.str_replace('"', '""', $name).'"');
                while ($row = $rows->fetch(\PDO::FETCH_ASSOC)) {
                    $columns = array_map(static fn ($col) => '"'.str_replace('"', '""', (string) $col).'"', array_keys($row));
                    $values = array_map(function ($value) use ($pdo): string {
                        if ($value === null) {
                            return 'NULL';
                        }
                        if (is_int($value) || is_float($value)) {
                            return (string) $value;
                        }

                        return $pdo->quote((string) $value);
                    }, array_values($row));
                    fwrite($fh, 'INSERT INTO "'.str_replace('"', '""', $name).'" ('.implode(',', $columns).') VALUES ('.implode(',', $values).");\n");
                }
            }

            $indexes = $pdo->query("SELECT sql FROM sqlite_master WHERE type='index' AND sql IS NOT NULL AND name NOT LIKE 'sqlite_%' ORDER BY name")
                ->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($indexes as $indexSql) {
                if (is_string($indexSql) && $indexSql !== '') {
                    fwrite($fh, $indexSql.";\n");
                }
            }

            fwrite($fh, "COMMIT;\n");
        } finally {
            fclose($fh);
        }
    }

    private function escapeSqlitePath(string $path): string
    {
        return str_replace("'", "''", $path);
    }

    private function dumpMysql(string $tempPath): void
    {
        $connection = (string) config('database.default');
        $config = config("database.connections.{$connection}", []);
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        $mysqldump = (string) env('DB_DUMP_PATH', 'mysqldump');
        $command = [
            $mysqldump,
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--single-transaction',
            '--routines',
            '--triggers',
            '--quick',
            '--result-file='.$tempPath,
            $database,
        ];

        $process = new Process($command, null, $password !== '' ? ['MYSQL_PWD' => $password] : null);
        $process->setTimeout(300);
        $process->run();

        if ($process->isSuccessful() && is_file($tempPath) && filesize($tempPath) > 0) {
            return;
        }

        // EN: Fallback to PDO SQL exporter when mysqldump is unavailable.
        // ES: Respaldo por exportador SQL vía PDO cuando mysqldump no está disponible.
        try {
            $this->dumpMysqlViaPdo($tempPath, $connection);
        } catch (\Throwable $e) {
            $detail = trim($process->getErrorOutput() ?: $process->getOutput());
            $detail = $detail !== '' ? ' mysqldump: '.$detail : '';
            throw new RuntimeException('No se pudo generar respaldo MySQL/MariaDB.'.$detail.' PDO: '.$e->getMessage(), previous: $e);
        }
    }

    private function dumpMysqlViaPdo(string $tempPath, string $connectionName): void
    {
        $pdo = DB::connection($connectionName)->getPdo();
        $fh = fopen($tempPath, 'wb');
        if ($fh === false) {
            throw new RuntimeException('Unable to create MySQL backup file. | No se pudo crear archivo de respaldo MySQL.');
        }

        try {
            fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;\n");
            $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM);
            foreach ($tables as $row) {
                $table = (string) ($row[0] ?? '');
                if ($table === '') {
                    continue;
                }
                $create = $pdo->query('SHOW CREATE TABLE `'.str_replace('`', '``', $table).'`')->fetch(\PDO::FETCH_ASSOC);
                $createSql = (string) ($create['Create Table'] ?? '');
                if ($createSql === '') {
                    continue;
                }
                fwrite($fh, 'DROP TABLE IF EXISTS `'.str_replace('`', '``', $table)."`;\n{$createSql};\n");
                $this->dumpTableRows($fh, $pdo, $table, 'mysql');
            }
            fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($fh);
        }
    }

    private function dumpPgsql(string $tempPath): void
    {
        $connection = (string) config('database.default');
        $config = config("database.connections.{$connection}", []);
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '5432');
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        $pgDump = (string) env('DB_DUMP_PATH', 'pg_dump');
        $command = [
            $pgDump,
            '--host='.$host,
            '--port='.$port,
            '--username='.$username,
            '--no-owner',
            '--no-privileges',
            '--format=plain',
            '--file='.$tempPath,
            $database,
        ];

        $env = null;
        if ($password !== '') {
            $env = array_merge($_ENV, $_SERVER, ['PGPASSWORD' => $password]);
        }

        $process = new Process($command, null, $env);
        $process->setTimeout(300);
        $process->run();

        if ($process->isSuccessful() && is_file($tempPath) && filesize($tempPath) > 0) {
            return;
        }

        // EN: Fallback to PDO SQL exporter when pg_dump is unavailable.
        // ES: Respaldo por exportador SQL vía PDO cuando pg_dump no está disponible.
        try {
            $this->dumpPgsqlViaPdo($tempPath, $connection);
        } catch (\Throwable $e) {
            $detail = trim($process->getErrorOutput() ?: $process->getOutput());
            $detail = $detail !== '' ? ' pg_dump: '.$detail : '';
            throw new RuntimeException('No se pudo generar respaldo PostgreSQL.'.$detail.' PDO: '.$e->getMessage(), previous: $e);
        }
    }

    private function dumpPgsqlViaPdo(string $tempPath, string $connectionName): void
    {
        $pdo = DB::connection($connectionName)->getPdo();
        $fh = fopen($tempPath, 'wb');
        if ($fh === false) {
            throw new RuntimeException('Unable to create PostgreSQL backup file. | No se pudo crear archivo de respaldo PostgreSQL.');
        }

        try {
            fwrite($fh, "BEGIN;\n");
            $tables = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE' ORDER BY table_name")
                ->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $table = (string) $table;
                if ($table === '') {
                    continue;
                }
                fwrite($fh, 'TRUNCATE TABLE "'.str_replace('"', '""', $table).'" RESTART IDENTITY CASCADE;'."\n");
                $this->dumpTableRows($fh, $pdo, $table, 'pgsql');
            }
            fwrite($fh, "COMMIT;\n");
        } finally {
            fclose($fh);
        }
    }

    private function dumpSqlServer(string $tempPath): void
    {
        // EN: SQL Server fallback uses PDO export (sqlcmd not assumed).
        // ES: SQL Server usa exportación PDO como respaldo (sqlcmd no asumido).
        $connection = (string) config('database.default');
        $this->dumpGenericSql($tempPath, $connection, 'sqlsrv');
    }

    private function dumpGenericSql(string $tempPath, ?string $connectionName = null, ?string $driver = null): void
    {
        $connectionName = $connectionName ?? (string) config('database.default');
        $driver = $driver ?? $this->normalizeDriver((string) config("database.connections.{$connectionName}.driver", $connectionName));
        $pdo = DB::connection($connectionName)->getPdo();
        $fh = fopen($tempPath, 'wb');
        if ($fh === false) {
            throw new RuntimeException('Unable to create SQL backup file. | No se pudo crear archivo de respaldo SQL.');
        }

        try {
            fwrite($fh, "-- Generic SQL data export ({$driver})\n");
            $tables = $this->listTables($pdo, $driver);
            foreach ($tables as $table) {
                $this->dumpTableRows($fh, $pdo, $table, $driver);
            }
        } finally {
            fclose($fh);
        }
    }

    /**
     * @return list<string>
     */
    private function listTables(\PDO $pdo, string $driver): array
    {
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return array_values(array_filter(array_map(static fn ($row) => (string) ($row[0] ?? ''), $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_NUM))));
        }

        if ($driver === 'sqlite') {
            return array_values(array_filter(array_map(static fn ($row) => (string) ($row[0] ?? ''), $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(\PDO::FETCH_NUM))));
        }

        if ($driver === 'pgsql') {
            return array_values(array_filter(array_map(static fn ($row) => (string) ($row[0] ?? ''), $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE' ORDER BY table_name")->fetchAll(\PDO::FETCH_NUM))));
        }

        // sqlsrv / generic
        return array_values(array_filter(array_map(static fn ($row) => (string) ($row[0] ?? ''), $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(\PDO::FETCH_NUM))));
    }

    private function dumpTableRows($fh, \PDO $pdo, string $table, string $driver): void
    {
        $quotedTable = $this->quoteIdentifier($table, $driver);
        $rows = $pdo->query("SELECT * FROM {$quotedTable}");
        while ($row = $rows->fetch(\PDO::FETCH_ASSOC)) {
            $columns = array_map(fn (string $col): string => $this->quoteIdentifier($col, $driver), array_keys($row));
            $values = array_map(function ($value) use ($pdo): string {
                if ($value === null) {
                    return 'NULL';
                }
                if (is_int($value) || is_float($value)) {
                    return (string) $value;
                }
                if (is_bool($value)) {
                    return $value ? '1' : '0';
                }

                return $pdo->quote((string) $value);
            }, array_values($row));

            fwrite($fh, "INSERT INTO {$quotedTable} (".implode(',', $columns).') VALUES ('.implode(',', $values).");\n");
        }
    }

    private function quoteIdentifier(string $identifier, string $driver): string
    {
        return match ($driver) {
            'mysql', 'mariadb' => '`'.str_replace('`', '``', $identifier).'`',
            'sqlsrv' => '['.str_replace(']', ']]', $identifier).']',
            default => '"'.str_replace('"', '""', $identifier).'"', // pgsql/sqlite/generic
        };
    }

    private function humanizeError(\Throwable $e): string
    {
        $message = $e->getMessage();

        if (str_contains($message, 'AccessDenied') || str_contains($message, 'InvalidAccessKeyId') || str_contains($message, 'SignatureDoesNotMatch')) {
            return 'Error de credenciales B2/S3: verifica B2_KEY_ID, B2_APPLICATION_KEY, B2_BUCKET y permisos. Detalle: '.$message;
        }

        if (str_contains($message, 'Could not resolve host') || str_contains($message, 'cURL error') || str_contains($message, 'Connection refused') || str_contains($message, 'endpoint')) {
            return 'Error de conexión/endpoint S3 Backblaze: verifica B2_ENDPOINT y B2_REGION. Detalle: '.$message;
        }

        if (
            str_contains($message, 'mysqldump')
            || str_contains($message, 'pg_dump')
            || str_contains($message, 'sqlcmd')
            || str_contains($message, 'VACUUM')
            || str_contains($message, 'ZipArchive')
            || str_contains($message, 'ZIP')
            || str_contains($message, 'SQL')
        ) {
            return 'Error del servidor/base de datos al generar respaldo: '.$message;
        }

        return 'No se pudo crear el respaldo: '.$message;
    }
}
