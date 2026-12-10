<?php

namespace App\Services;

use App\Models\SystemBackup;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class DatabaseBackupService
{
    /**
     * Run a database backup and persist its history record.
     * Ejecuta un respaldo de base de datos y guarda su historial.
     */
    public function run(string $origin = 'manual', ?User $user = null): SystemBackup
    {
        $diskName = $this->diskName();
        $fileName = $this->fileName();
        $path = 'backups/database/'.$fileName;
        $tempPath = $this->tempPath($fileName);

        $record = SystemBackup::query()->create([
            'name' => $fileName,
            'disk' => $diskName,
            'path' => $path,
            'size_bytes' => 0,
            'origin' => $origin,
            'status' => 'failed',
            'error_message' => null,
            'user_id' => $user?->id,
        ]);

        try {
            $this->dumpTo($tempPath);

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

            $this->applyRetention($diskName);

            return $record->fresh();
        } catch (\Throwable $e) {
            $record->forceFill([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 1000),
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
    public function applyRetention(?string $diskName = null): void
    {
        $limit = max(1, (int) SystemSetting::get('backup_retention_count', '15'));
        $diskName = $diskName ?? $this->diskName();

        $oldBackups = SystemBackup::query()
            ->where('disk', $diskName)
            ->where('status', 'completed')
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
                // EN: Ignore remote delete failures; DB record is still removed to keep list consistent.
                // ES: Ignora fallos al borrar remoto; se elimina el registro para mantener consistencia.
            }

            $backup->delete();
        }
    }

    public function diskName(): string
    {
        return (string) (SystemSetting::get('backup_disk', env('BACKUPS_DISK', env('BACKUP_DISK', 'local'))) ?: 'local');
    }

    public function fileName(): string
    {
        $connection = config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver", 'mysql');
        $extension = $driver === 'sqlite' ? 'sqlite.gz' : 'sql.gz';
        $prefix = (string) config('backup.backup.name', env('BACKUP_NAME', config('app.name', 'upel')));

        return str($prefix)->slug('-').'-'.now()->format('Y-m-d-His').'.'.$extension;
    }

    private function tempPath(string $fileName): string
    {
        $dir = storage_path('app/backup-temp');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        return $dir.DIRECTORY_SEPARATOR.$fileName;
    }

    private function dumpTo(string $tempPath): void
    {
        $connection = config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver", 'mysql');

        if ($driver === 'sqlite') {
            $this->dumpSqlite($tempPath);

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->dumpMysql($tempPath);

            return;
        }

        throw new RuntimeException("Unsupported database driver [{$driver}] for backups.");
    }

    private function dumpSqlite(string $tempPath): void
    {
        $connectionName = config('database.default');
        $database = (string) config("database.connections.{$connectionName}.database", '');

        // EN: For file-based SQLite, use VACUUM INTO when possible, else copy+gzip.
        // ES: Para SQLite en archivo, usa VACUUM INTO cuando sea posible, si no copia+gzip.
        if ($database !== '' && $database !== ':memory:' && is_file($database)) {
            $tempSqlite = $tempPath.'.sqlite';
            try {
                $pdo = DB::connection($connectionName)->getPdo();
                $pdo->exec("VACUUM INTO '".$this->escapeSqlitePath($tempSqlite)."'");
                $source = fopen($tempSqlite, 'rb');
                $target = gzopen($tempPath, 'wb9');
                if ($source === false || $target === false) {
                    if (is_resource($source)) {
                        fclose($source);
                    }
                    if (is_resource($target)) {
                        gzclose($target);
                    }
                    throw new RuntimeException('Unable to create SQLite backup. | No se pudo crear respaldo SQLite.');
                }
                try {
                    stream_copy_to_stream($source, $target);
                } finally {
                    fclose($source);
                    gzclose($target);
                }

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
        $gz = gzopen($tempPath, 'wb9');
        if ($gz === false) {
            throw new RuntimeException('Unable to create SQLite backup. | No se pudo crear respaldo SQLite.');
        }

        try {
            gzwrite($gz, "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n");
            $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
                ->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($tables as $table) {
                $name = (string) $table['name'];
                $sql = (string) ($table['sql'] ?? '');
                if ($name === '' || $sql === '') {
                    continue;
                }
                gzwrite($gz, "DROP TABLE IF EXISTS \"{$name}\";\n{$sql};\n");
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
                    gzwrite($gz, 'INSERT INTO "'.str_replace('"', '""', $name).'" ('.implode(',', $columns).') VALUES ('.implode(',', $values).");\n");
                }
            }

            $indexes = $pdo->query("SELECT sql FROM sqlite_master WHERE type='index' AND sql IS NOT NULL AND name NOT LIKE 'sqlite_%' ORDER BY name")
                ->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($indexes as $indexSql) {
                if (is_string($indexSql) && $indexSql !== '') {
                    gzwrite($gz, $indexSql.";\n");
                }
            }

            gzwrite($gz, "COMMIT;\n");
        } finally {
            gzclose($gz);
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
            $database,
        ];

        $process = new Process($command, null, $password !== '' ? ['MYSQL_PWD' => $password] : null);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('mysqldump failed: '.trim($process->getErrorOutput() ?: $process->getOutput()));
        }

        $gz = gzopen($tempPath, 'wb9');
        if ($gz === false) {
            throw new RuntimeException('Unable to create backup archive. | No se pudo crear el archivo de respaldo.');
        }

        try {
            gzwrite($gz, $process->getOutput());
        } finally {
            gzclose($gz);
        }
    }
}
