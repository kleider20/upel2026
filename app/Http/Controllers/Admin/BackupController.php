<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\SystemBackup;
use App\Models\SystemSetting;
use App\Services\AuditLogger;
use App\Services\BackupService;
use App\Services\DatabaseBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backups,
        private readonly DatabaseBackupService $databaseBackups,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorizeBackups($request);

        $disk = $this->databaseBackups->diskName();
        $preference = $this->databaseBackups->diskPreference();
        $b2Bucket = (string) config('filesystems.disks.b2.bucket', env('B2_BUCKET', ''));
        $b2Region = (string) config('filesystems.disks.b2.region', env('B2_REGION', ''));
        $b2Endpoint = (string) config('filesystems.disks.b2.endpoint', '');

        return Inertia::render('admin/backups/index', [
            'status' => $this->backups->status(),
            'settings' => [
                'enabled' => filter_var(SystemSetting::get('backup_auto_enabled', 'false'), FILTER_VALIDATE_BOOLEAN),
                'frequency' => (string) SystemSetting::get('backup_frequency', 'daily'),
                'time' => (string) SystemSetting::get('backup_time', '02:00'),
                'retention_count' => (int) SystemSetting::get('backup_retention_count', '15'),
                'auto_files' => (string) SystemSetting::get('backup_auto_files', 'both'),
                'disk' => $preference,
                'disk_label' => $disk === 'backup' || $disk === 'local'
                    ? 'Local (storage/app/backup)'
                    : 'Backblaze B2 · '.($b2Bucket !== '' ? $b2Bucket : 'bucket no configurado'),
            ],
            'disk_options' => [
                [
                    'value' => 'local',
                    'label' => 'Local (servidor)',
                    'description' => 'storage/app/backup',
                ],
                [
                    'value' => 'b2',
                    'label' => 'Backblaze B2 (S3)',
                    'description' => $b2Bucket !== '' ? "Bucket: {$b2Bucket}" : 'Bucket no configurado',
                ],
            ],
            'b2' => [
                'bucket' => $b2Bucket,
                'region' => $b2Region,
                'endpoint' => $b2Endpoint,
                'configured' => $b2Bucket !== '' && $b2Region !== '',
            ],
            'summary' => [
                'database' => SystemBackup::query()->where('type', 'database')->where('status', 'completed')->count(),
                'files_private' => SystemBackup::query()->where('type', 'files_private')->where('status', 'completed')->count(),
                'files_public' => SystemBackup::query()->where('type', 'files_public')->where('status', 'completed')->count(),
                'last_backup_at' => SystemBackup::query()->where('status', 'completed')->latest()->value('created_at')?->format('d/m/Y H:i:s'),
            ],
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        $this->authorizeBackups($request);

        $validated = $request->validate([
            'type' => ['nullable', 'in:database,files_private,files_public,all,files'],
        ]);
        $type = (string) ($validated['type'] ?? 'database');
        $types = match ($type) {
            'all' => ['database', 'files_private', 'files_public'],
            'files' => ['files_private', 'files_public'],
            default => [$type],
        };

        $created = [];
        $errors = [];

        foreach ($types as $backupType) {
            try {
                $backup = $this->databaseBackups->run('manual', $request->user(), $backupType);
                $created[] = $backup->type_label ?? $backupType;
                $this->audit->log('Respaldo manual ejecutado', [
                    'backup_id' => $backup->id,
                    'type' => $backup->type,
                    'disk' => $backup->disk,
                    'path' => $backup->path,
                ], 'info');
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
                $this->audit->log('Respaldo manual falló', [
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

        return back()->with('success', 'Respaldo(s) creado(s) correctamente: '.implode(', ', $created).'.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorizeBackups($request);

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'frequency' => ['required', 'in:daily,weekly,monthly'],
            'time' => ['required', 'date_format:H:i'],
            'retention_count' => ['required', 'integer', 'min:1', 'max:100'],
            'auto_files' => ['required', 'in:none,private,public,both'],
            'disk' => ['required', 'in:local,b2'],
        ]);

        SystemSetting::set('backup_auto_enabled', $validated['enabled'] ? 'true' : 'false', 'backups');
        SystemSetting::set('backup_frequency', $validated['frequency'], 'backups');
        SystemSetting::set('backup_time', $validated['time'], 'backups');
        SystemSetting::set('backup_retention_count', (string) $validated['retention_count'], 'backups');
        SystemSetting::set('backup_auto_files', $validated['auto_files'], 'backups');
        SystemSetting::set('backup_disk', (string) $validated['disk'], 'backups');
        SystemSetting::set('backup_disk_explicit', 'true', 'backups');

        $this->audit->log('Configuración de respaldos actualizada', $validated, 'info');

        return back()->with('success', 'Configuración de respaldos guardada.');
    }

    public function download(Request $request, SystemBackup $backup): StreamedResponse|RedirectResponse
    {
        $this->authorizeBackups($request);

        if (! Storage::disk($backup->disk)->exists($backup->path)) {
            return back()->with('error', 'El archivo de respaldo no existe en el disco.');
        }

        $this->audit->log('Respaldo descargado', ['backup_id' => $backup->id, 'name' => $backup->name], 'info');

        return Storage::disk($backup->disk)->download($backup->path, $backup->name);
    }

    public function destroy(Request $request, SystemBackup $backup): RedirectResponse
    {
        $this->authorizeBackups($request);

        try {
            if (Storage::disk($backup->disk)->exists($backup->path)) {
                Storage::disk($backup->disk)->delete($backup->path);
            }
        } catch (\Throwable) {
            // EN: Continue deleting DB record even if remote delete fails.
            // ES: Continúa eliminando el registro aunque falle el borrado remoto.
        }

        $this->audit->log('Respaldo eliminado', ['backup_id' => $backup->id, 'name' => $backup->name, 'disk' => $backup->disk], 'warning');
        $backup->delete();

        return back()->with('success', 'Respaldo eliminado.');
    }

    public function testConnection(Request $request): RedirectResponse
    {
        $this->authorizeBackups($request);

        $result = $this->backups->testConnection();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    private function authorizeBackups(Request $request): void
    {
        $user = $request->user();
        abort_unless($user?->can(Permission::BackupsManage->value), 403);
        abort_unless($user?->hasRole(Role::SuperAdmin->value), 403);
    }
}
