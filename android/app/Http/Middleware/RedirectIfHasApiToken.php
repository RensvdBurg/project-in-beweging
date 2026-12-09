<?php

namespace App\Http\Middleware;

use App\Support\TokenStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Al ingelogd (token bewaard)? Dan niet naar het inlogscherm maar naar home.
 */
class RedirectIfHasApiToken
{
    public function __construct(private readonly TokenStore $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->tokens->has()) {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
