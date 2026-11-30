<?php

namespace App\Services;

use App\Models\DatabaseConnection;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * Gestiona los snapshots en frío. Nunca cambia la conexión del proceso en caliente.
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

        Log::channel('database')->info('Conexión activa cambiada', ['name' => $name]);

        return true;
    }

    public function createManualBackup(string $target): bool
    {
        $source = database_path('upel2026.db');

        if (! File::exists($source)) {
            return false;
        }

        if (File::exists($target)) {
            File::delete($target);
        }

        File::ensureDirectoryExists(dirname($target));

        DB::statement("VACUUM INTO '".addslashes($target)."'");

        Log::channel('database')->info('Respaldo creado', ['path' => $target]);

        return File::exists($target);
    }

    public function syncGlobalBackup(): bool
    {
        return $this->createManualBackup(database_path('upel2026global.db'));
    }

    /**
     * No hay conmutación en caliente: solo registra el evento para alertar.
     */
    public function attemptAutoFallback(): bool
    {
        Log::channel('database')->error('La base principal no responde; se requiere restauración manual');

        return false;
    }
}
