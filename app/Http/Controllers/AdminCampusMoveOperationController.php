<?php

namespace App\Http\Controllers;

use App\Http\Requests\RollbackCampusMoveRequest;
use App\Models\CampusMoveOperation;
use App\Services\DocumentDirectoryService;
use Illuminate\Http\RedirectResponse;

/**
 * Rollback auditado de cambios de núcleo.
 */
class AdminCampusMoveOperationController extends Controller
{
    public function __construct(private readonly DocumentDirectoryService $directory) {}

    public function rollback(RollbackCampusMoveRequest $request, CampusMoveOperation $operation): RedirectResponse
    {
        $force = $request->wantsForce();

        if ($force) {
            abort_unless($request->boolean('reviewed'), 422, 'El rollback forzado requiere revisión manual.');
        }

        $this->directory->rollbackCampusMove($operation, $request->user(), $force);

        return back()->with('success', 'El cambio de núcleo fue revertido.');
    }
}
