<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupCollection;
use Spatie\Backup\BackupDestination\BackupDestination;
use Symfony\Component\Process\ExecutableFinder;
use Throwable;

/**
 * State y operaciones de los respaldos cifrados de la base de datos.
 *
 * Los archivos de expedientes no se incluyen aquí: viven en su propio bucket
 * S3 protegido con versionado y Object Lock.
 */
class BackupService
{
    public function __construct(
        private readonly ExecutableFinder $executables = new ExecutableFinder,
    ) {}

    public function diskName(): string
    {
        return $this->stringConfig('backup.backup.destination.disks.0', 'backblaze');
    }

    public function backupName(): string
    {
        return $this->stringConfig('backup.backup.name', $this->stringConfig('app.name', 'upel'));
    }

    public function isConfigured(): bool
    {
        $disk = $this->diskName();

        return filled(config("filesystems.disks.{$disk}.key"))
            && filled(config("filesystems.disks.{$disk}.secret"))
            && filled(config("filesystems.disks.{$disk}.bucket"))
            && filled(config("filesystems.disks.{$disk}.endpoint"));
    }

    /**
     * Resumen del destino de respaldos sin escribir en él.
     *
     * @return array<string, mixed>
     */
    public function status(): array
    {
        $disk = $this->diskName();
        $configured = $this->isConfigured();

        $backups = new BackupCollection;
        $connectionError = null;

        if ($configured) {
            try {
                $destination = BackupDestination::create($disk, $this->backupName());
                $connectionError = $destination->connectionError?->getMessage();

                if ($connectionError === null) {
                    $backups = $destination->backups();
                }
            } catch (Throwable $exception) {
                $connectionError = $exception->getMessage();
            }
        } else {
            $connectionError = 'Faltan las credenciales de Backblaze en el entorno.';
        }

        $maxAgeInDays = $this->maxAgeInDays();
        $newest = $backups->first();

        return [
            'configured' => $configured,
            'disk' => $disk,
            'bucket' => $this->stringConfig("filesystems.disks.{$disk}.bucket"),
            'endpoint' => $this->stringConfig("filesystems.disks.{$disk}.endpoint"),
            'backup_name' => $this->backupName(),
            'encrypted' => filled(config('backup.backup.password')),
            'connected' => $connectionError === null,
            'connection_error' => $connectionError,
            'total_backups' => $backups->count(),
            'total_size' => (int) $backups->sum(static fn (Backup $backup): float => $backup->sizeInBytes()),
            'last_backup_at' => $newest?->date()->toIso8601String(),
            'last_backup_human' => $newest?->date()->diffForHumans(),
            'last_backup_size' => $newest instanceof Backup ? (int) $newest->sizeInBytes() : null,
            'max_age_days' => $maxAgeInDays,
            'healthy' => $newest instanceof Backup
                && $newest->date()->greaterThanOrEqualTo(now()->subDays($maxAgeInDays)),
            'recent_backups' => $this->recentBackups($backups),
            'dumper' => $this->dumperStatus(),
            'schedule' => [
                'run' => '01:30',
                'clean' => '01:00',
                'monitor' => '02:30',
            ],
        ];
    }

    /**
     * Comprueba escritura, lectura y borrado reales en el bucket.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'message' => 'Faltan las credenciales de Backblaze en el entorno.',
            ];
        }

        $disk = Storage::disk($this->diskName());
        $path = $this->backupName().'/.connection-test-'.now()->format('YmdHis');

        try {
            $disk->put($path, 'ok');
            $contents = $disk->get($path);
            $disk->delete($path);
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'message' => 'No se pudo conectar con el bucket: '.$exception->getMessage(),
            ];
        }

        if ($contents !== 'ok') {
            return [
                'ok' => false,
                'message' => 'El bucket respondió, pero la lectura del archivo de prueba no coincide.',
            ];
        }

        return [
            'ok' => true,
            'message' => 'Conexión verificada: escritura, lectura y borrado correctos.',
        ];
    }

    /**
     * Ejecuta un respaldo cifrado de la base de datos.
     *
     * @return array{ok: bool, message: string}
     */
    public function run(): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'message' => 'Faltan las credenciales de Backblaze en el entorno.',
            ];
        }

        if (! filled(config('backup.backup.password'))) {
            return [
                'ok' => false,
                'message' => 'Define BACKUP_PASSWORD: el respaldo debe ir cifrado.',
            ];
        }

        $dumper = $this->dumperStatus();

        if (! $dumper['available']) {
            return [
                'ok' => false,
                'message' => "El servidor no tiene el binario {$dumper['binary']} para volcar {$dumper['driver']}.",
            ];
        }

        @set_time_limit(0);

        try {
            $exitCode = Artisan::call('backup:run', ['--only-db' => true]);
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'message' => 'El respaldo falló: '.$exception->getMessage(),
            ];
        }

        if ($exitCode !== 0) {
            return [
                'ok' => false,
                'message' => 'El respaldo falló. Revisa los registros del sistema.',
            ];
        }

        return [
            'ok' => true,
            'message' => 'Respaldo cifrado creado y subido a Backblaze.',
        ];
    }

    /**
     * @return array<int, array{path: string, date: string, date_human: string, size: int}>
     */
    private function recentBackups(BackupCollection $backups): array
    {
        return $backups
            ->take(10)
            ->map(static fn (Backup $backup): array => [
                'path' => $backup->path(),
                'date' => $backup->date()->toIso8601String(),
                'date_human' => $backup->date()->format('d/m/Y H:i'),
                'size' => (int) $backup->sizeInBytes(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{driver: string, binary: string|null, available: bool}
     */
    private function dumperStatus(): array
    {
        $connection = $this->stringConfig('database.default', 'mysql');
        $driver = $this->stringConfig("database.connections.{$connection}.driver", $connection);

        $binary = match ($driver) {
            'mysql', 'mariadb' => 'mysqldump',
            'pgsql' => 'pg_dump',
            default => null,
        };

        return [
            'driver' => $driver,
            'binary' => $binary,
            'available' => $binary === null || $this->executables->find($binary) !== null,
        ];
    }

    private function maxAgeInDays(): int
    {
        $checks = config('backup.monitor_backups.0.health_checks', []);

        if (is_array($checks)) {
            foreach ($checks as $class => $value) {
                if (is_string($class) && str_contains($class, 'MaximumAgeInDays') && is_numeric($value)) {
                    return max(1, (int) $value);
                }
            }
        }

        return 1;
    }

    private function stringConfig(string $key, string $default = ''): string
    {
        $value = config($key);

        return is_string($value) ? $value : $default;
    }
}
