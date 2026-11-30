<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateNucleoConfigRequest;
use App\Services\NucleoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class SystemSettingsController extends Controller
{
    public function __construct(private readonly NucleoService $nucleos) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can(Permission::SettingsManage->value), 403);

        return Inertia::render('admin/dashboard/system-settings/index', [
            'nucleos' => $this->nucleos->getAllNucleos()
                ->map(static fn ($nucleo): array => [
                    'id' => $nucleo->id,
                    'codigo' => $nucleo->codigo,
                    'nombre' => $nucleo->nombre,
                    'nombre_completo' => $nucleo->nombre_completo,
                    'tipo' => $nucleo->tipo,
                    'activo' => $nucleo->activo,
                ])
                ->values()
                ->all(),
            'current_nucleo_id' => $this->nucleos->getCurrentNucleoId(),
        ]);
    }

    public function updateNucleo(UpdateNucleoConfigRequest $request): RedirectResponse
    {
        $nucleoId = (int) $request->validated('nucleo_id');
        $this->nucleos->updateNucleoConfig(['nucleo_id' => $nucleoId]);

        Log::channel('database')->info('Núcleo activo cambiado', ['nucleo_id' => $nucleoId]);

        return back()->with('success', 'El núcleo activo fue actualizado.');
    }
}
