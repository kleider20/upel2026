<?php

namespace App\Http\Controllers;

use App\Http\Requests\RollbackNucleoMoveRequest;
use App\Models\NucleoMoveOperation;
use App\Services\DocumentDirectoryService;
use Illuminate\Http\RedirectResponse;

/**
 * Rollback auditado de cambios de núcleo.
 */
class AdminNucleoMoveOperationController extends Controller
{
    public function __construct(private readonly DocumentDirectoryService $directory) {}

    public function rollback(RollbackNucleoMoveRequest $request, NucleoMoveOperation $operation): RedirectResponse
    {
        $force = $request->wantsForce();

        if ($force) {
            abort_unless($request->boolean('reviewed'), 422, 'El rollback forzado requiere revisión manual.');
        }

        $this->directory->rollbackNucleoMove($operation, $request->user(), $force);

        return back()->with('success', 'El cambio de núcleo fue revertido.');
    }
}
