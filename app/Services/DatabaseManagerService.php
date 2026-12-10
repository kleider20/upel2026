<?php

namespace App\Services;

use App\Models\DatabaseConnection;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * EN: Manages cold database snapshots. It never switches the live connection in-process.
 * ES: Gestiona snapshots en frío. Nunca cambia la conexión del proceso en caliente.
 */
class DatabaseManagerService
{
    public function getActiveConnection(): ?DatabaseConnection
    {
        return DatabaseConnection::query()->where('is_active', true)->first();
    }

    /** @return Collection<int, DatabaseConnection> */
    public function getAllConnections(): Collection
    {
        return DatabaseConnection::query()->orderBy('priority')->get();
    }

    /** @return array<int, array<string, mixed>> */
    public function checkAllConnectionsHealth(): array
    {
        return $this->getAllConnections()
            ->map(static function (DatabaseConnection $connection): array {
                $healthy = $connection->checkHealth();

                return [
                    'id' => $connection->id,
                    'name' => $connection->name,
                    'is_healthy' => $healthy,
                    'health_error' => $connection->health_error,
                    'size' => $connection->getDatabaseSize(),
                    'last_modified' => $connection->getLastModified()?->format('d/m/Y H:i'),
                ];
            })
            ->all();
    }

    public function setActiveConnection(string $name): bool
    {
        $connection = DatabaseConnection::query()->where('name', $name)->firstOrFail();

        if (! $connection->checkHealth()) {
            return false;
        }

        DB::transaction(static function () use ($connection): void {
            DatabaseConnection::query()->where('is_active', true)->update(['is_active' => false]);
            $connection->forceFill(['is_active' => true])->save();
        });

        Log::channel('database')->info('Active database connection changed. | Conexión activa cambiada.', ['name' => $name]);

        return true;
    }

    public function createManualBackup(string $target): bool
    {
        $driver = (string) config('database.default');

        // EN: Legacy global snapshot is only meaningful for SQLite file databases.
        // ES: El snapshot global legado solo aplica a bases de datos SQLite en archivo.
        if ($driver !== 'sqlite') {
            throw new RuntimeException(
                'La sincronización global solo está disponible para SQLite. '
                .'Para MySQL/B2 usa "Crear respaldo de Base de Datos". '
                ."(Motor actual: {$driver})"
            );
        }

        $source = database_path('upel2026.db');

        if (! File::exists($source)) {
            throw new RuntimeException("No se encontró la base de datos SQLite principal en: {$source}");
        }

        if (File::exists($target)) {
            File::delete($target);
        }

        File::ensureDirectoryExists(dirname($target));

        try {
            // EN: VACUUM INTO creates a consistent SQLite snapshot.
            // ES: VACUUM INTO crea un snapshot consistente de SQLite.
            DB::statement("VACUUM INTO '".addslashes($target)."'");
        } catch (\Throwable $e) {
            Log::channel('database')->error('Global SQLite snapshot failed. | Falló el snapshot global SQLite.', [
                'target' => $target,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('No se pudo sincronizar el respaldo global: '.$e->getMessage(), previous: $e);
        }

        if (! File::exists($target)) {
            throw new RuntimeException('No se pudo sincronizar el respaldo global: no se generó el archivo de destino.');
        }

        Log::channel('database')->info('Global backup synced. | Respaldo global actualizado.', ['path' => $target]);

        return true;
    }

    public function syncGlobalBackup(): bool
    {
        return $this->createManualBackup(database_path('upel2026global.db'));
    }

    /**
     * EN: No hot failover happens here; this only records the alert.
     * ES: No hay conmutación en caliente; solo registra la alerta.
     */
    public function attemptAutoFallback(): bool
    {
        Log::channel('database')->error('Primary database is unavailable; manual restore required. | La base principal no responde; se requiere restauración manual.');

        return false;
    }
}
