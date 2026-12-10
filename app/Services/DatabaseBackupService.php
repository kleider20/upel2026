<?php

namespace App\Services;

use App\Models\SystemBackup;
use App\Models\SystemSetting;
use App\Models\User;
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
        $diskName = $this->diskName();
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
                default => throw new RuntimeException('Unsupported backup type. | Tipo de respaldo no soportado.'),
            };

            $size = is_file($tempPath) ? (int) filesize($tempPath) : 0;
            if ($size <= 0) {
                throw new RuntimeException('Backup file is empty. | El archivo de respaldo está vacío.');
            }

            $stream = fopen($tempPath, 'rb');
            if ($stream === false) {
                throw new RuntimeException('Unable to read backup file. | No se pudo leer el archivo de respaldo.');
            }

            try {
                Storage::disk($diskName)->put($path, $stream);
            } finally {
                fclose($stream);
            }

            if (! Storage::disk($diskName)->exists($path)) {
                throw new RuntimeException('Backup upload could not be verified. | No se pudo verificar la subida del respaldo.');
            }

            $remoteSize = (int) Storage::disk($diskName)->size($path);
            if ($remoteSize <= 0) {
                throw new RuntimeException('Uploaded backup size is invalid. | El tamaño del respaldo subido no es válido.');
            }

            $record->forceFill([
                'status' => 'completed',
                'size_bytes' => $remoteSize,
                'error_message' => null,
            ])->save();

            $this->applyRetention($diskName, $type);

            return $record->fresh();
        } catch (\Throwable $e) {
            $message = $this->humanizeError($e);
            $record->forceFill([
                'status' => 'failed',
                'error_message' => mb_substr($message, 0, 1500),
            ])->save();

            throw new RuntimeException($message, previous: $e);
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

            $backup->delete();
        }
    }

    public function diskName(): string
    {
        $disk = (string) (SystemSetting::get('backup_disk', env('BACKUPS_DISK', env('BACKUP_DISK', 'local'))) ?: 'local');

        return $disk === 'local' ? 'backup' : $disk;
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
        $connection = config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver", 'mysql');
        $dumpName = $driver === 'sqlite' ? 'database.sqlite' : 'database.sql';
        $tempDump = $zipPath.'.'.$dumpName;

        try {
            if ($driver === 'sqlite') {
                $this->dumpSqlite($tempDump);
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                $this->dumpMysql($tempDump);
            } else {
                throw new RuntimeException("Unsupported database driver [{$driver}] for backups.");
            }

            $this->zipFiles($zipPath, [$tempDump => $dumpName]);
        } finally {
            if (is_file($tempDump)) {
                @unlink($tempDump);
            }
        }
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
     * @return array{0:string,1:string}
     */
    private function sourceForFiles(string $scope): array
    {
        $docsDisk = (string) config('admissions.documents.disk', 'local');

        if ($scope === 'public') {
            if ($docsDisk === 'b2') {
                return ['b2', 'public'];
            }

            return ['public', ''];
        }

        // private
        if ($docsDisk === 'b2') {
            return ['b2', 'private'];
        }

        return ['local', ''];
    }

    /**
     * @param  array<string,string>  $files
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
        $connection = config('database.default');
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

        if (! $process->isSuccessful()) {
            throw new RuntimeException('mysqldump failed: '.trim($process->getErrorOutput() ?: $process->getOutput()));
        }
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

        if (str_contains($message, 'mysqldump') || str_contains($message, 'VACUUM') || str_contains($message, 'ZipArchive') || str_contains($message, 'ZIP')) {
            return 'Error del servidor/base de datos al generar respaldo: '.$message;
        }

        return 'No se pudo crear el respaldo: '.$message;
    }
}
