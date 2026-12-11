<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\SystemBackup;
use App\Models\SystemSetting;
use App\Services\AuditLogger;
use App\Services\BackupTrashService;
use App\Services\DatabaseBackupService;
use App\Support\StorageModeResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FileBackupController extends Controller
{
    public function __construct(
        private readonly DatabaseBackupService $backups,
        private readonly BackupTrashService $trash,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorizeBackups($request);

        // EN: Auto-sync file backup history with real storage on every page load (best effort).
        // ES: Sincroniza automáticamente el historial de respaldos de archivos con el almacenamiento real en cada carga (mejor esfuerzo).
        try {
            $this->backups->syncWithStorage('files');
        } catch (\Throwable $e) {
            $request->session()->now('error', 'No se pudo sincronizar el almacenamiento de respaldos: '.$e->getMessage());
        }

        $disk = $this->backups->diskName();
        $documentsMode = StorageModeResolver::documentsMode();
        $documentsBucket = (string) config('filesystems.disks.b2_documents.bucket', 'upel2026-private');

        // EN: Resolve the human-readable document storage origin from the real storage mode.
        // ES: Resuelve el origen legible del almacenamiento documental desde el modo real de almacenamiento.
        $documentDiskLabel = match ($documentsMode) {
            StorageModeResolver::MODE_B2 => "Backblaze B2 · {$documentsBucket}",
            StorageModeResolver::MODE_BOTH => 'Ambos (Local + Backblaze B2)',
            default => 'Local (storage/app/private & public)',
        };

        return Inertia::render('admin/file-backups/index', [
            'disk' => $disk,
            'disk_label' => $disk === 'local' ? 'Local (storage/app/backup)' : 'Backblaze B2 · '.(string) config("filesystems.disks.{$disk}.bucket", 'respaldos-upel2026'),
            'document_disk_label' => $documentDiskLabel,
            'backups' => SystemBackup::query()
                ->with('user:id,name')
                ->whereIn('type', ['files_private', 'files_public'])
                ->latest()
                ->limit(50)
                ->get()
                ->map(static fn (SystemBackup $backup): array => [
                    'id' => $backup->id,
                    'name' => $backup->name,
                    'type' => $backup->type,
                    'type_label' => $backup->type === 'files_public' ? 'Archivos Public' : 'Archivos Private',
                    'disk' => $backup->disk,
                    'disk_label' => in_array((string) $backup->disk, ['local', 'backup'], true) ? 'Local' : 'Backblaze B2',
                    'path' => $backup->path,
                    'size_bytes' => $backup->size_bytes,
                    'origin' => $backup->origin,
                    'origin_label' => $backup->origin === 'automatic' ? 'Automático' : 'Manual',
                    'status' => $backup->status,
                    'status_label' => match ($backup->status) {
                        'completed' => 'Completado',
                        'missing' => 'No físico',
                        default => 'Fallido',
                    },
                    'error_message' => $backup->error_message,
                    'user_name' => $backup->user?->name,
                    'created_at' => $backup->created_at?->format('d/m/Y H:i:s'),
                    'download_url' => route('admin.backups.download', $backup),
                    'delete_url' => route('admin.file-backups.destroy', $backup),
                ])->values()->all(),
            'trashed_count' => SystemBackup::query()->onlyTrashed()->whereIn('type', ['files_private', 'files_public'])->count(),
            'trash_url' => route('admin.backups.trash'),
            'storage_settings' => [
                'documents_storage_mode' => StorageModeResolver::documentsMode(),
                'file_backups_storage_mode' => StorageModeResolver::fileBackupsMode(),
            ],
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        $this->authorizeBackups($request);

        $validated = $request->validate([
            'type' => ['required', 'in:files_private,files_public,all,files'],
        ]);

        $type = (string) $validated['type'];
        $types = match ($type) {
            'all', 'files' => ['files_private', 'files_public'],
            default => [$type],
        };

        $created = [];
        $errors = [];

        foreach ($types as $backupType) {
            try {
                $backup = $this->backups->run('manual', $request->user(), $backupType);
                $created[] = $backup->type === 'files_public' ? 'Archivos Public' : 'Archivos Private';
                $this->audit->log('Respaldo manual de archivos ejecutado', [
                    'backup_id' => $backup->id,
                    'type' => $backup->type,
                    'disk' => $backup->disk,
                    'path' => $backup->path,
                ], 'info');
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
                $this->audit->log('Respaldo manual de archivos falló', [
                    'type' => $backupType,
                    'error' => $e->getMessage(),
                ], 'error');
            }
        }

        if ($errors !== []) {
            $message = implode(' | ', $errors);

            return back()->with('error', $created !== []
                ? 'Algunos respaldos se crearon, pero hubo errores: '.$message
                : $message);
        }

        return back()->with('success', 'Respaldo(s) de archivos creado(s) correctamente: '.implode(', ', $created).'.');
    }

    public function syncStorage(Request $request): RedirectResponse
    {
        $this->authorizeBackups($request);

        try {
            $private = $this->backups->syncWithStorage('files_private');
            $public = $this->backups->syncWithStorage('files_public');
            $scanned = $private['scanned'] + $public['scanned'];
            $imported = $private['imported'] + $public['imported'];
            $missing = $private['marked_missing'] + $public['marked_missing'];

            return back()->with('success', "Sincronización completada. Encontrados: {$scanned}. Importados: {$imported}. Marcados sin archivo: {$missing}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateStorageSettings(Request $request): RedirectResponse
    {
        $this->authorizeBackups($request);

        $validated = $request->validate([
            'documents_storage_mode' => ['required', 'in:local,b2,both'],
            'file_backups_storage_mode' => ['required', 'in:local,b2,both'],
        ]);

        SystemSetting::set('documents_storage_mode', $validated['documents_storage_mode'], 'storage');
        SystemSetting::set('documents_storage_mode_explicit', 'true', 'storage');
        SystemSetting::set('file_backups_storage_mode', $validated['file_backups_storage_mode'], 'storage');
        SystemSetting::set('file_backups_storage_mode_explicit', 'true', 'storage');

        // EN: Keep legacy backup_disk in sync when a single-disk mode is selected.
        // ES: Mantiene backup_disk legado sincronizado cuando se selecciona un modo de un solo disco.
        if ($validated['file_backups_storage_mode'] !== 'both') {
            $disk = $validated['file_backups_storage_mode'] === 'b2' ? 'b2_backups' : 'local';
            SystemSetting::set('backup_disk', $disk, 'backups');
            SystemSetting::set('backup_disk_explicit', 'true', 'backups');
        }

        $this->audit->log('Configuración de almacenamiento de archivos actualizada', $validated, 'info');

        return back()->with('success', 'Configuración de almacenamiento de archivos guardada.');
    }

    public function destroy(Request $request, SystemBackup $backup): RedirectResponse
    {
        $this->authorizeBackups($request);
        abort_unless(in_array($backup->type, ['files_private', 'files_public'], true), 404);

        $this->trash->trash($backup, $request->user());

        return back()->with('success', 'Respaldo de archivos enviado a la papelera.');
    }

    private function authorizeBackups(Request $request): void
    {
        $user = $request->user();
        abort_unless($user?->can(Permission::BackupsManage->value), 403);
        abort_unless($user?->hasRole(Role::SuperAdmin->value), 403);
    }
}
