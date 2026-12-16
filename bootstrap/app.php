<?php

use App\Http\Middleware\DatabaseFallbackMiddleware;
use App\Http\Middleware\EnsurePasswordIsDefined;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveCampusContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // No se confía en X-Forwarded-For: eso evita la evasión del throttle
        // mediante rotación de ese header. Si Wasmer publica la IP de su proxy,
        // usar $middleware->trustProxies(at: 'IP') con headers explícitos.

        // EN: JS-set cookies read on the server must skip encryption.
        // ES: Las cookies escritas por JS que se leen en el servidor no se cifran.
        $middleware->encryptCookies(except: [
            'appearance',
            'sidebar_state',
            'upel_selected_campus',
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'password.defined' => EnsurePasswordIsDefined::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('administracion', 'administracion/*')
            ? route('admin.login')
            : route('login'));

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            DatabaseFallbackMiddleware::class,
            ResolveCampusContext::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
