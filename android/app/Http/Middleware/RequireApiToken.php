<?php

namespace App\Http\Middleware;

use App\Support\TokenStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alleen verder met een bewaard API-token; anders naar het inlogscherm.
 * (Of het token nog geldig is, merkt de app bij de eerste API-aanroep: zie bootstrap/app.php.)
 */
class RequireApiToken
{
    public function __construct(private readonly TokenStore $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->tokens->has()) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}
