<?php

namespace App\Http\Middleware;

use App\Services\SetupStatusService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockSetupWizard
{
    public function __construct(private readonly SetupStatusService $setup) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->setup->isConfigured() && $request->is('setup', 'setup/*')) {
            abort(403, 'La instancia ya fue configurada. El asistente está bloqueado.');
        }

        return $next($request);
    }
}
