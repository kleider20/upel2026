<?php

namespace App\Http\Middleware;

use App\Services\DatabaseManagerService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class DatabaseFallbackMiddleware
{
    public function __construct(private readonly DatabaseManagerService $databases) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            if (! $this->databases->attemptAutoFallback()) {
                abort(503, 'La base de datos no está disponible. Contacta al administrador.');
            }
        }

        return $next($request);
    }
}
