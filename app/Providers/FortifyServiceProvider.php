<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Responses\LoginResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     * Registra cualquier servicio de la aplicación.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     * Arranca cualquier servicio de la aplicación.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureAuthentication();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Authenticate the user by validating the portal they are trying to enter from.
     * Autentica al usuario validando el portal desde el que intenta ingresar.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::query()
                ->where(Fortify::username(), $request->input(Fortify::username()))
                ->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            $portal = $request->string('portal')->toString();

            // EN: Super admin can only sign in from the administrative portal.
            // ES: El superadministrador solo puede iniciar sesión desde el portal administrativo.
            if ($portal !== Role::Admin->value && $user->hasRole(Role::SuperAdmin->value)) {
                throw ValidationException::withMessages([
                    Fortify::username() => 'El superadministrador debe iniciar sesión exclusivamente desde el portal administrativo.',
                ]);
            }

            $requiredPermission = match ($portal) {
                Role::Estudiante->value => Permission::StudentPortal->value,
                Role::Profesor->value => Permission::ProfessorPortal->value,
                Role::Graduado->value => Permission::GraduatePortal->value,
                Role::Admin->value => null,
                default => false,
            };

            if ($requiredPermission === false || ($requiredPermission === null
                ? ! $user->isAdminPortalUser()
                : ! $user->can($requiredPermission))) {
                throw ValidationException::withMessages([
                    Fortify::username() => $this->portalErrorMessage($portal),
                ]);
            }

            return $user;
        });
    }

    /**
     * Error message when the email does not belong to the chosen portal.
     * Mensaje de error cuando el correo no pertenece al portal elegido.
     */
    private function portalErrorMessage(string $portal): string
    {
        return match ($portal) {
            Role::Estudiante->value => 'No existe ninguna cuenta de estudiante registrada con este correo.',
            Role::Profesor->value => 'No existe ninguna cuenta de profesor registrada con este correo.',
            Role::Graduado->value => 'No existe ninguna cuenta de graduado registrada con este correo.',
            Role::Admin->value => 'Este correo no tiene acceso al portal administrativo.',
            default => 'Selecciona un tipo de acceso válido.',
        };
    }

    /**
     * Configure Fortify actions.
     * Configura las acciones de Fortify.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     * Configura las vistas de Fortify.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn (Request $request) => Inertia::render(
            $request->user()?->can(Permission::StudentPortal->value)
                ? 'student/confirm-password/index'
                : 'auth/confirm-password',
        ));
    }

    /**
     * Configure rate limiting.
     * Configura la limitación de tasa.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
