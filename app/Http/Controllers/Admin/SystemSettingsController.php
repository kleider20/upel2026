<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCampusConfigRequest;
use App\Services\CampusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class SystemSettingsController extends Controller
{
    public function __construct(private readonly CampusService $campuses) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can(Permission::SettingsManage->value), 403);

        return Inertia::render('admin/dashboard/system-settings/index', [
            'campuses' => $this->campuses->getAllCampuses()
                ->map(static fn ($campus): array => [
                    'id' => $campus->id,
                    'code' => $campus->code,
                    'name' => $campus->name,
                    'full_name' => $campus->full_name,
                    'is_active' => $campus->is_active,
                ])
                ->values()
                ->all(),
            'current_campus_id' => $this->campuses->getCurrentCampusId(),
        ]);
    }

    public function updateCampus(UpdateCampusConfigRequest $request): RedirectResponse
    {
        $campusId = (int) $request->validated('campus_id');
        $this->campuses->updateCampusConfig(['campus_id' => $campusId]);

        Log::channel('database')->info('Nǧcleo activo cambiado', ['campus_id' => $campusId]);

        return back()->with('success', 'El nǧcleo activo fue actualizado.');
    }
}
