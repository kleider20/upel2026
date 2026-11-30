<?php

namespace App\Http\Middleware;

use App\Services\NucleoContextResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveNucleoContext
{
    public function __construct(private readonly NucleoContextResolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->resolver->resolve($request);

        return $next($request);
    }
}
