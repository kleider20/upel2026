<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\SwitchDatabaseRequest;
use App\Http\Requests\UpdateDatabaseConnectionRequest;
use App\Models\DatabaseConnection;
use App\Services\DatabaseBackupService;
use App\Services\DatabaseManagerService;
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

        return back()->with('success', 'Estado de salud actualizado.');
    }

    public function createBackup(Request $request): RedirectResponse
    {
        $this->authorize($request);

        try {
            $backup = $this->backups->run('manual', $request->user(), 'database');

            return back()->with('success', 'Respaldo de base de datos creado correctamente ('.($backup->path).').');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function syncGlobalBackup(Request $request): RedirectResponse
    {
        $this->authorize($request);
        $ok = $this->databases->syncGlobalBackup();

        return back()->with(
            $ok ? 'success' : 'error',
            $ok ? 'Respaldo global actualizado.' : 'No se pudo sincronizar el respaldo global.',
        );
    }

    public function updateConnection(UpdateDatabaseConnectionRequest $request, DatabaseConnection $connection): RedirectResponse
    {
        $connection->update($request->validated());

        return back()->with('success', 'La conexión fue actualizada.');
    }
}
