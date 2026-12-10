<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Doet niets. Voor middleware van de site die in de app geen zin heeft (zie bootstrap/app.php).
 */
class PassThrough
{
    public function handle(Request $request, Closure $next, mixed ...$parameters): Response
    {
        return $next($request);
    }
}
