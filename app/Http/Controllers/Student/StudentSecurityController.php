<?php

namespace App\Http\Controllers\Student;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\TwoFactorAuthenticationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class StudentSecurityController extends Controller
{
    /**
     * Apartado de seguridad del portal estudiantil.
     */
    public function index(TwoFactorAuthenticationRequest $request): Response
    {
        $user = $request->user();

        abort_unless($user?->can(Permission::StudentPortal->value), 403);

        $props = [
            'email' => $user->email,
            'passwordRules' => PasswordRule::defaults()->toPasswordRulesString(),
            'canManageTwoFactor' => Features::canManageTwoFactorAuthentication(),
            'twoFactorEnabled' => false,
            'requiresConfirmation' => false,
        ];

        if ($props['canManageTwoFactor']) {
            $request->ensureStateIsValid();

            $props['twoFactorEnabled'] = $user->hasEnabledTwoFactorAuthentication();
            $props['requiresConfirmation'] = Features::optionEnabled(
                Features::twoFactorAuthentication(),
                'confirm',
            );
        }

        return Inertia::render('student/seguridad/index', $props);
    }

    /**
     * Envía al correo institucional del estudiante un enlace para restablecer
     * su contraseña sin cerrar la sesión actual.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user?->can(Permission::StudentPortal->value), 403);

        $status = Password::broker('users')->sendResetLink([
            'email' => $user->email,
        ]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with(
                'success',
                'Te enviamos un enlace para restablecer tu contraseña a tu correo institucional.',
            );
        }

        return back()->with(
            'error',
            'No se pudo enviar el enlace de restablecimiento. Inténtalo de nuevo más tarde.',
        );
    }
}
