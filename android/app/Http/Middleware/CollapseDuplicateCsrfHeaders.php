<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * NativePHP zet in de WebView zelf een X-CSRF-TOKEN-header in elk verzoek. Stuurt JavaScript
 * van de site die header ook mee (zoals settings-page.js bij het opslaan), dan komen er twee
 * aan en wordt de waarde "token, token". Laravel ziet dat als een verkeerd token (419).
 *
 * Zijn alle delen gelijk, dan maken we er weer één token van. Verschillen ze, dan blijft de
 * header zoals hij is (en weigert Laravel het verzoek gewoon).
 */
class CollapseDuplicateCsrfHeaders
{
    private const HEADERS = ['X-CSRF-TOKEN', 'X-XSRF-TOKEN'];

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::HEADERS as $name) {
            $value = $request->headers->get($name);

            if ($value === null || ! str_contains($value, ',')) {
                continue;
            }

            $parts = array_unique(array_map(trim(...), explode(',', $value)));

            if (count($parts) === 1) {
                $request->headers->set($name, $parts[0]);
            }
        }

        return $next($request);
    }
}
