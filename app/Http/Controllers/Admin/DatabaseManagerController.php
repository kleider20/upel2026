<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\SwitchDatabaseRequest;
use App\Http\Requests\UpdateDatabaseConnectionRequest;
use App\Models\DatabaseConnection;
use App\Models\SystemBackup;
use App\Models\SystemSetting;
use App\Services\DatabaseBackupService;
use App\Services\DatabaseManagerService;
use App\Support\StorageModeResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DatabaseManagerController extends Controller
{
    public function __construct(
        private readonly DatabaseManagerService $databases,
        private readonly DatabaseBackupService $backups,
    ) {}

    private function authorize(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->can(Permission::SettingsManage->value),
            403,
        );
    }

    public function index(Request $request): Response
    {
        $this->authorize($request);

        // EN: Auto-sync backup history with real storage on every page load (best effort).
        // ES: Sincroniza automáticamente el historial con el almacenamiento real en cada carga (mejor esfuerzo).
        try {
            $this->backups->syncWithStorage('database');
        } catch (\Throwable $e) {
            $request->session()->now('error', 'No se pudo sincronizar el almacenamiento de respaldos: '.$e->getMessage());
        }

        return Inertia::render('admin/dashboard/database-manager/index', [
            'connections' => $this->databases->getAllConnections()
                ->map(static fn (DatabaseConnection $connection): array => [
                    'id' => $connection->id,
                    'name' => $connection->name,
                    'display_name' => $connection->display_name,
                    'status' => $connection->status,
                    'is_active' => $connection->is_active,
                    'auto_fallback' => $connection->auto_fallback,
                    'is_healthy' => $connection->is_healthy,
                    'health_error' => $connection->health_error,
                    'size' => $connection->getDatabaseSize(),
                    'last_modified' => $connection->getLastModified()?->format('d/m/Y H:i'),
                ])
                ->values()
                ->all(),
            'backups' => SystemBackup::query()
                ->with('user:id,name')
                ->where('type', 'database')
                ->latest()
                ->limit(50)
                ->get()
                ->map(static fn (SystemBackup $backup): array => [
                    'id' => $backup->id,
                    'name' => $backup->name,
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
                    'delete_url' => route('admin.backups.destroy', $backup),
                ])->values()->all(),
            'storage_settings' => [
                'database_storage_mode' => StorageModeResolver::databaseStorageMode(),
                'db_backups_storage_mode' => StorageModeResolver::dbBackupsMode(),
            ],
        ]);
    }

    public function switchDatabase(SwitchDatabaseRequest $request): RedirectResponse
    {
        $ok = $this->databases->setActiveConnection((string) $request->validated('name'));

        return back()->with(
            $ok ? 'success' : 'error',
            $ok ? 'La conexión activa fue cambiada.' : 'No se pudo activar esa conexión.',
        );
    }

    public function checkHealth(Request $request): RedirectResponse
    {
        $this->authorize($request);
        $this->databases->checkAllConnectionsHealth();
        $summary = $this->databases->activeConnectionSummary();

        $message = 'Estado de salud actualizado.';
        if (($summary['summary'] ?? '') !== '') {
            $message .= ' Motor activo: '.$summary['summary'].'.';
        }

        return back()->with('success', $message);
    }

    public function createBackup(Request $request): RedirectResponse
    {
        $this->authorize($request);

        try {
            $backup = $this->backups->run('manual', $request->user(), 'database');

            return back()->with('success', 'Respaldo de base de datos creado correctamente ('.$backup->path.').');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function syncGlobalBackup(Request $request): RedirectResponse
    {
        $this->authorize($request);

        try {
            $this->databases->syncGlobalBackup();

            return back()->with('success', 'Respaldo global actualizado.');
        } catch (\Throwable $e) {
            // EN: Surface the real technical reason in the toast.
            // ES: Mostrar el motivo técnico real en el toast.
            return back()->with('error', $e->getMessage());
        }
    }

    public function syncStorage(Request $request): RedirectResponse
    {
        $this->authorize($request);

        try {
            $result = $this->backups->syncWithStorage('database');

            return back()->with('success', "Sincronización completada. Encontrados: {$result['scanned']}. Importados: {$result['imported']}. Marcados sin archivo: {$result['marked_missing']}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateStorageSettings(Request $request): RedirectResponse
    {
        $this->authorize($request);

        $validated = $request->validate([
            'database_storage_mode' => ['required', 'in:local,b2,both'],
            'db_backups_storage_mode' => ['required', 'in:local,b2,both'],
        ]);

        SystemSetting::set('database_storage_mode', $validated['database_storage_mode'], 'storage');
        SystemSetting::set('database_storage_mode_explicit', 'true', 'storage');
        SystemSetting::set('db_backups_storage_mode', $validated['db_backups_storage_mode'], 'storage');
        SystemSetting::set('db_backups_storage_mode_explicit', 'true', 'storage');

        // EN: Keep legacy backup_disk in sync when a single-disk mode is selected.
        // ES: Mantiene backup_disk legado sincronizado cuando se selecciona un modo de un solo disco.
        if ($validated['db_backups_storage_mode'] !== 'both') {
            $disk = $validated['db_backups_storage_mode'] === 'b2' ? 'b2_backups' : 'local';
            SystemSetting::set('backup_disk', $disk, 'backups');
            SystemSetting::set('backup_disk_explicit', 'true', 'backups');
        }

        return back()->with('success', 'Configuración de almacenamiento de base de datos guardada.');
    }

    public function updateConnection(UpdateDatabaseConnectionRequest $request, DatabaseConnection $connection): RedirectResponse
    {
        $connection->update($request->validated());

        return back()->with('success', 'La conexión fue actualizada.');
    }
}
