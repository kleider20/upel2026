<?php

namespace App\Http\Controllers;

use App\Http\Requests\MoveUserCampusRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Cambia solo el núcleo de un usuario y su perfil de estudiante.
 */
class AdminUserCampusController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function move(MoveUserCampusRequest $request, User $user): RedirectResponse
    {
        $nucleoId = $request->integer('campus_id');
        $oldCampusId = $user->campus_id;

        DB::transaction(function () use ($user, $nucleoId): void {
            $user->update(['campus_id' => $nucleoId]);

            StudentProfile::withoutGlobalScope('campus')
                ->where('user_id', $user->id)
                ->update(['campus_id' => $nucleoId]);
        });

        $this->audit->log('Usuario cambiado de núcleo', [
            'actor_id' => $request->user()?->id,
            'user_id' => $user->id,
            'old_campus_id' => $oldCampusId,
            'new_campus_id' => $nucleoId,
        ]);

        return back()->with('success', 'El núcleo del usuario fue actualizado.');
    }
}
