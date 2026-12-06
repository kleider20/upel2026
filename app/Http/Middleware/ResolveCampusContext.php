<?php

namespace App\Http\Middleware;

use App\Services\CampusContextResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active campus context for the current request.
 * Resuelve el contexto de sede activa para la petici?n actual.
 */
class ResolveCampusContext
{
    public function __construct(private readonly CampusContextResolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->resolver->resolve($request);

        return $next($request);
    }
}
