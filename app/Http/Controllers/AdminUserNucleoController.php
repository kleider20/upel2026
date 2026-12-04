<?php

namespace App\Http\Controllers;

use App\Http\Requests\MoveUserNucleoRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Cambia solo el núcleo de un usuario y su perfil de estudiante.
 */
class AdminUserNucleoController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function move(MoveUserNucleoRequest $request, User $user): RedirectResponse
    {
        $nucleoId = $request->integer('nucleo_id');
        $oldNucleoId = $user->nucleo_id;

        DB::transaction(function () use ($user, $nucleoId): void {
            $user->update(['nucleo_id' => $nucleoId]);

            StudentProfile::withoutGlobalScope('nucleo')
                ->where('user_id', $user->id)
                ->update(['nucleo_id' => $nucleoId]);
        });

        $this->audit->log('Usuario cambiado de núcleo', [
            'actor_id' => $request->user()?->id,
            'user_id' => $user->id,
            'old_nucleo_id' => $oldNucleoId,
            'new_nucleo_id' => $nucleoId,
        ]);

        return back()->with('success', 'El núcleo del usuario fue actualizado.');
    }
}
