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
            ->map(function (DatabaseConnection $connection): array {
                $healthy = $this->checkConnectionHealth($connection);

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

    /**
     * EN: Check a configured connection. Active/default connection is verified against the real PDO connection.
     * ES: Verifica una conexión configurada. La activa/por defecto se valida contra la conexión PDO real.
     */
    private function checkConnectionHealth(DatabaseConnection $connection): bool
    {
        $default = (string) config('database.default');

        if ($connection->is_active || $connection->name === $default) {
            return $this->checkActiveDatabaseHealth($connection);
        }

        return $connection->checkHealth();
    }

    private function checkActiveDatabaseHealth(DatabaseConnection $connection): bool
    {
        try {
            $pdo = DB::connection()->getPdo();
            DB::connection()->select('SELECT 1');

            $summary = $this->activeConnectionSummary($pdo);

            $connection->forceFill([
                'is_healthy' => true,
                'health_error' => null,
                'last_health_check' => now(),
            ])->save();

            // EN: Store summary for the controller toast via request cycle (returned separately).
            // ES: El resumen se devuelve por checkAllConnectionsHealth/summary helper.
            $connection->setAttribute('health_summary', $summary);

            return true;
        } catch (\Throwable $e) {
            $connection->forceFill([
                'is_healthy' => false,
                'health_error' => 'Error de conexión real: '.$e->getMessage(),
                'last_health_check' => now(),
            ])->save();

            return false;
        }
    }

    /**
     * @return array{driver:string,label:string,database:string,version:string,summary:string}
     */
    public function activeConnectionSummary(?\PDO $pdo = null): array
    {
        $connectionName = (string) config('database.default');
        $driver = strtolower((string) config("database.connections.{$connectionName}.driver", $connectionName));
        $database = (string) config("database.connections.{$connectionName}.database", '');
        $label = DatabaseBackupService::driverLabel($driver);
        $version = '';

        try {
            $pdo = $pdo ?? DB::connection()->getPdo();
            $version = (string) ($pdo->getAttribute(\PDO::ATTR_SERVER_VERSION) ?: '');
        } catch (\Throwable) {
            // EN: Version is optional. | ES: La versión es opcional.
        }

        $summary = trim($label.($database !== '' ? " · BD: {$database}" : '').($version !== '' ? " · v{$version}" : ''));

        return [
            'driver' => $driver,
            'label' => $label,
            'database' => $database,
            'version' => $version,
            'summary' => $summary,
        ];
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
        $connectionName = (string) config('database.default');
        $driver = strtolower((string) config("database.connections.{$connectionName}.driver", $connectionName));
        $label = DatabaseBackupService::driverLabel($driver);

        // EN: Legacy global snapshot is only meaningful for SQLite file databases.
        // ES: El snapshot global legado solo aplica a bases de datos SQLite en archivo.
        if ($driver !== 'sqlite') {
            throw new RuntimeException(
                "El motor activo es {$label}. La sincronización global (snapshot local) solo aplica a SQLite. "
                .'Usa "Crear respaldo de Base de Datos" para generar un respaldo del motor actual.'
            );
        }

        $configured = (string) config("database.connections.{$connectionName}.database", database_path('database.sqlite'));
        $source = $this->resolveSqlitePath($configured);

        if ($source === null || $source === ':memory:' || ! File::exists($source)) {
            throw new RuntimeException(
                'No se encontró el archivo SQLite configurado para la conexión activa'
                .($configured !== '' ? ": {$configured}" : '.')
            );
        }

        if (File::exists($target)) {
            File::delete($target);
        }

        File::ensureDirectoryExists(dirname($target));

        try {
            // EN: VACUUM INTO creates a consistent SQLite snapshot.
            // ES: VACUUM INTO crea un snapshot consistente de SQLite.
            DB::connection($connectionName)->statement("VACUUM INTO '".$this->escapeSqlitePath($target)."'");
        } catch (\Throwable $e) {
            Log::channel('database')->error('Global SQLite snapshot failed. | Falló el snapshot global SQLite.', [
                'target' => $target,
                'source' => $source,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('No se pudo sincronizar el respaldo global: '.$e->getMessage(), previous: $e);
        }

        if (! File::exists($target)) {
            throw new RuntimeException('No se pudo sincronizar el respaldo global: no se generó el archivo de destino.');
        }

        Log::channel('database')->info('Global backup synced. | Respaldo global actualizado.', ['path' => $target, 'source' => $source]);

        return true;
    }

    private function resolveSqlitePath(string $database): ?string
    {
        if ($database === '' || $database === ':memory:') {
            return $database;
        }

        if (File::exists($database)) {
            return $database;
        }

        $candidate = database_path($database);
        if (File::exists($candidate)) {
            return $candidate;
        }

        return $database;
    }

    private function escapeSqlitePath(string $path): string
    {
        return str_replace("'", "''", $path);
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
