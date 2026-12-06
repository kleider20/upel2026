<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\InitialPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Rescate de contraseñas desde el panel administrativo.
 *
 * El superadministrador queda fuera de este flujo: su rescate es exclusivamente
 * por Artisan. Los roles administrativos están limitados a estudiantes y
 * profesores de su propio núcleo, incluso cuando ven todos los núcleos.
 */
class AdminUserPasswordController extends Controller
{
    /**
     * Genera una contraseña temporal y envía el correo de acceso.
     */
    public function store(Request $request, User $user, InitialPasswordService $passwords): RedirectResponse
    {
        $target = $this->authorizeTarget($request, $user);
        $credentials = $this->issue($request, $target, $passwords);

        return back()
            ->with('success', 'Se restableció la contraseña de '.$target->name.'. Se envió un correo con las credenciales.')
            ->with($this->passwordFlash($credentials, $target));
    }

    /**
     * Revela la contraseña temporal una sola vez.
     */
    public function reveal(Request $request, User $user, InitialPasswordService $passwords): JsonResponse
    {
        $target = $this->authorizeTarget($request, $user);

        $password = $passwords->reveal($target->id, (string) $request->query('token', ''));

        abort_if($password === null, 404, 'La contraseña ya fue consultada o expiró.');

        return response()->json([
            'email' => $target->email,
            'password' => $password,
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Genera otra contraseña temporal y reenvía el correo.
     */
    public function regenerate(Request $request, User $user, InitialPasswordService $passwords): RedirectResponse
    {
        $target = $this->authorizeTarget($request, $user);
        $credentials = $this->issue($request, $target, $passwords);

        return back()
            ->with('success', 'Se generó una nueva contraseña temporal y se envió el correo.')
            ->with($this->passwordFlash($credentials, $target));
    }

    /**
     * Emite las credenciales y deja constancia de la operación en la auditoría.
     *
     * @return array{token: string, password: string}
     */
    private function issue(Request $request, User $target, InitialPasswordService $passwords): array
    {
        $credentials = $passwords->issue($target);

        app(AuditLogger::class)->log('Contraseña restablecida desde el panel', [
            'actor_id' => $request->user()?->id,
            'target_id' => $target->id,
            'target_email' => $target->email,
        ]);

        return $credentials;
    }

    /**
     * Valida permiso, rol del destinatario y pertenencia al núcleo.
     */
    private function authorizeTarget(Request $request, User $target): User
    {
        $actor = $request->user();

        abort_unless(
            $actor?->can(Permission::PasswordReset->value),
            403,
            'No tienes permiso para restablecer contraseñas.',
        );

        abort_if(
            $target->hasRole(Role::SuperAdmin->value),
            403,
            'La contraseña del superadministrador solo se restablece por Artisan.',
        );

        // The superadmin is the only exception to the campus limit and
        // can also rescue admin, dean, and coordinator users.
        // El superadministrador es la única excepción del límite de núcleo y
        // puede socorrer también a admin, decano y coordinador.
        if ($actor->hasRole(Role::SuperAdmin->value)) {
            return $target;
        }

        abort_unless(
            $target->hasAnyRole([Role::Estudiante->value, Role::Profesor->value]),
            403,
            'Solo puedes restablecer contraseñas de estudiantes y profesores.',
        );

        abort_if($actor->campus_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');

        abort_unless(
            $target->campus_id === $actor->campus_id,
            403,
            'Solo puedes restablecer contraseñas de usuarios de tu núcleo.',
        );

        return $target;
    }

    /**
     * @param  array{token: string, password: string}  $credentials
     * @return array<string, string>
     */
    private function passwordFlash(array $credentials, User $target): array
    {
        return [
            'initial_password_token' => $credentials['token'],
            'initial_password_email' => $target->email,
            'initial_password_subject' => $target->name,
            'initial_password_reveal_url' => route('admin.users.password.credentials', ['user' => $target->id]),
            'initial_password_regenerate_url' => route('admin.users.password.regenerate', ['user' => $target->id]),
        ];
    }
}
