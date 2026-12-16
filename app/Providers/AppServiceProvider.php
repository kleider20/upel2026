<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\SystemSetting;
use App\Services\CampusContextResolver;
use App\Services\CampusService;
use App\Services\DatabaseManagerService;
use App\Services\EmailTemplateRenderer;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Mime\Part\DataPart;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     * Registra cualquier servicio de la aplicación.
     */
    public function register(): void
    {
        $this->app->singleton(CampusService::class);
        $this->app->singleton(CampusContextResolver::class);
        $this->app->singleton(DatabaseManagerService::class);
    }

    /**
     * Bootstrap any application services.
     * Arranca cualquier servicio de la aplicación.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // EN: Render password reset mail from the editable DB template while keeping
        // Laravel's default ResetPassword notification class (tests/flow compatible).
        // ES: Renderiza el correo de restablecimiento desde la plantilla editable en BD
        // manteniendo la clase ResetPassword por defecto de Laravel (compatible con tests/flujo).
        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expire = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');
            $variables = [
                'usuario' => (string) ($notifiable->name ?? 'Usuario'),
                'correo' => (string) $notifiable->getEmailForPasswordReset(),
                'url_restablecer' => $url,
                'minutos_expiracion' => (string) $expire,
            ];

            $resolved = app(EmailTemplateRenderer::class)->resolve('password_reset', $variables, [
                'subject' => 'Restablecimiento de contraseña - '.config('app.name'),
                'title' => 'Restablecer contraseña',
                'body' => "Hola {{usuario}}:\n\nRecibimos una solicitud para restablecer la contraseña de tu cuenta en la Plataforma Académica UPEL.\n\nEste enlace vence en {{minutos_expiracion}} minutos. Si no solicitaste este cambio, puedes ignorar este mensaje.",
                'button_text' => 'Restablecer contraseña',
            ]);

            return (new MailMessage)
                ->subject($resolved['subject'])
                ->markdown('mail.templates.generic', [
                    'title' => $resolved['title'],
                    'body' => $resolved['body'],
                    'buttonText' => $resolved['button_text'],
                    'buttonUrl' => $url,
                    'subcopy' => 'Si tienes problemas con el botón, copia y pega este enlace en tu navegador: '.$url,
                ]);
        });

        // EN: Embed official/custom logos as CID attachments for every outgoing HTML mail.
        // ES: Inserta logos oficiales/personalizados como adjuntos CID en todo correo HTML saliente.
        Event::listen(MessageSending::class, static function (MessageSending $event): void {
            $html = $event->message->getHtmlBody();

            if (! is_string($html) || $html === '') {
                return;
            }

            $leftPath = (string) SystemSetting::get('mail_logo_left_path', 'images/logos/upel-logo.png');
            $rightPath = (string) SystemSetting::get('mail_logo_right_path', 'images/logos/impm-logo.png');

            $resolve = static function (string $path, string $defaultPublicPath, string $defaultCid): array {
                $isCustom = str_starts_with($path, 'mail-logos/');
                $file = $isCustom ? storage_path('app/public/'.$path) : public_path($path !== '' ? $path : $defaultPublicPath);

                return [
                    'cid' => $isCustom ? 'mail-logo-'.md5($path).'@upel-impm' : $defaultCid,
                    'path' => $file,
                ];
            };

            $logos = [
                $resolve($leftPath, 'images/logos/upel-logo.png', 'upel-logo@upel-impm'),
                $resolve($rightPath, 'images/logos/impm-logo.png', 'impm-logo@upel-impm'),
            ];

            foreach ($logos as $logo) {
                $cid = $logo['cid'];
                $path = $logo['path'];

                if (! str_contains($html, 'cid:'.$cid) || ! is_file($path)) {
                    continue;
                }

                $mime = mime_content_type($path) ?: 'image/png';
                $part = (new DataPart(fopen($path, 'r'), basename($path), $mime))
                    ->asInline()
                    ->setContentId($cid);

                $event->message->addPart($part);
            }
        });

        // The superadministrator is the master role: it answers "yes" to any
        // permission without depending on the row existing in the database.
        // El superadministrador es el rol maestro: responde "sí" a cualquier
        // permiso sin depender de que la fila exista en la base de datos.
        Gate::before(static function (object $user, string $ability): ?bool {
            return method_exists($user, 'hasRole') && $user->hasRole(Role::SuperAdmin->value)
                ? true
                : null;
        });

        if (app()->isProduction() || str_ends_with(request()->getHost(), '.trycloudflare.com')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     * Configura comportamientos por defecto para aplicaciones listas para producción.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
