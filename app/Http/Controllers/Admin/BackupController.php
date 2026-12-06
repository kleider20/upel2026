<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backups,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorizeBackups($request);

        return Inertia::render('admin/backups/index', [
            'status' => $this->backups->status(),
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        $this->authorizeBackups($request);

        $result = $this->backups->run();

        $this->audit->log(
            'Respaldo manual ejecutado',
            ['ok' => $result['ok']],
            $result['ok'] ? 'info' : 'error',
        );

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function testConnection(Request $request): RedirectResponse
    {
        $this->authorizeBackups($request);

        $result = $this->backups->testConnection();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    private function authorizeBackups(Request $request): void
    {
        abort_unless($request->user()?->can(Permission::BackupsManage->value), 403);
    }
}
