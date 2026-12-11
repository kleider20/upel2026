<?php

namespace App\Providers;

use App\Enums\Role;
use App\Services\CampusContextResolver;
use App\Services\CampusService;
use App\Services\DatabaseManagerService;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Events\MessageSending;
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

        // EN: Embed official logos as CID attachments for every outgoing HTML mail.
        // ES: Inserta los logos oficiales como adjuntos CID en todo correo HTML saliente.
        Event::listen(MessageSending::class, static function (MessageSending $event): void {
            $html = $event->message->getHtmlBody();

            if (! is_string($html) || $html === '') {
                return;
            }

            $logos = [
                'upel-logo@upel-impm' => public_path('images/logos/upel-logo.png'),
                'impm-logo@upel-impm' => public_path('images/logos/impm-logo.png'),
            ];

            foreach ($logos as $cid => $path) {
                if (! str_contains($html, 'cid:'.$cid) || ! is_file($path)) {
                    continue;
                }

                $part = (new DataPart(fopen($path, 'r'), basename($path), 'image/png'))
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
