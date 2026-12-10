<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * App-brug: een sessie die alleen tijdens dit verzoek bestaat (geen cookie, niets opgeslagen).
 * De meldingen tussen twee schermen bewaart de app zelf (zie AppBridge).
 */
class UseArraySession
{
    public function handle(Request $request, Closure $next): Response
    {
        config(['session.driver' => 'array']);

        return $next($request);
    }
}
