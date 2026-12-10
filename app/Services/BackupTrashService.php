<?php

namespace App\Services;

use App\Models\SystemBackup;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Trash lifecycle for backups: soft-delete, restore and permanent purge.
 * Ciclo de papelera para respaldos: soft-delete, restauración y purga permanente.
 */
class BackupTrashService
{
    public const RETENTION_DAYS = [15, 30];

    public const DEFAULT_RETENTION_DAYS = 30;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * EN: Configured retention window, clamped to the supported 15/30-day values.
     * ES: Ventana de retención configurada, limitada a los valores admitidos de 15/30 días.
     */
    public function retentionDays(): int
    {
        $days = (int) SystemSetting::get('backup_trash_retention_days', (string) self::DEFAULT_RETENTION_DAYS);

        return in_array($days, self::RETENTION_DAYS, true) ? $days : self::DEFAULT_RETENTION_DAYS;
    }

    /**
     * EN: Move a backup to the trash without removing its physical ZIP.
     * ES: Mueve un respaldo a la papelera sin eliminar su ZIP físico.
     */
    public function trash(SystemBackup $backup, ?User $actor): void
    {
        $retentionDays = $this->retentionDays();
        $purgeAfter = now()->addDays($retentionDays);

        $backup->forceFill([
            'deleted_by' => $actor?->id,
            'purge_after' => $purgeAfter,
        ])->save();

        $backup->delete();

        $this->audit->log('Respaldo enviado a la papelera', [
            'backup_id' => $backup->id,
            'name' => $backup->name,
            'type' => $backup->type,
            'disk' => $backup->disk,
            'path' => $backup->path,
            'retention_days' => $retentionDays,
            'purge_after' => $purgeAfter->toISOString(),
            'actor_id' => $actor?->id,
            'actor' => $actor?->name ?? 'Sistema automático',
        ], 'warning');
    }

    /**
     * EN: Restore a backup from the trash and clear its purge metadata.
     * ES: Restaura un respaldo de la papelera y limpia sus datos de purga.
     */
    public function restore(SystemBackup $backup, ?User $actor): void
    {
        $backup->restore();
        $backup->forceFill([
            'deleted_by' => null,
            'purge_after' => null,
        ])->save();

        $this->audit->log('Respaldo restaurado desde la papelera', [
            'backup_id' => $backup->id,
            'name' => $backup->name,
            'type' => $backup->type,
            'disk' => $backup->disk,
            'path' => $backup->path,
            'actor_id' => $actor?->id,
            'actor' => $actor?->name ?? 'Sistema automático',
        ]);
    }

    /**
     * EN: Permanently delete a backup: physical ZIP, database row and audit trail.
     * ES: Elimina un respaldo definitivamente: ZIP físico, fila de BD y auditoría.
     */
    public function purge(SystemBackup $backup, ?User $actor): void
    {
        $fileExisted = false;

        try {
            $disk = Storage::disk($backup->disk);
            $fileExisted = $disk->exists($backup->path);

            if ($fileExisted) {
                $disk->delete($backup->path);
            }
        } catch (\Throwable) {
            // EN: The audit trail must still be written even if the remote disk fails.
            // ES: La auditoría debe registrarse aunque falle el disco remoto.
        }

        $this->audit->log('Respaldo eliminado permanentemente', [
            'backup_id' => $backup->id,
            'name' => $backup->name,
            'type' => $backup->type,
            'disk' => $backup->disk,
            'path' => $backup->path,
            'size_bytes' => $backup->size_bytes,
            'file_existed' => $fileExisted,
            'deleted_at' => $backup->deleted_at?->toISOString(),
            'purge_after' => $backup->purge_after?->toISOString(),
            'actor_id' => $actor?->id,
            'actor' => $actor?->name ?? 'Sistema automático',
        ], 'warning');

        $backup->forceDelete();
    }

    /**
     * EN: Purge every trashed backup whose retention deadline has passed.
     * ES: Purga todos los respaldos en papelera cuya retención ya venció.
     */
    public function purgeExpired(): int
    {
        $expired = SystemBackup::query()
            ->onlyTrashed()
            ->whereNotNull('purge_after')
            ->where('purge_after', '<=', now())
            ->get();

        foreach ($expired as $backup) {
            $this->purge($backup, null);
        }

        return $expired->count();
    }
}
