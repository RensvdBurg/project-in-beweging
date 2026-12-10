<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * NativePHP geeft de body van een fetch()-verzoek apart door aan de telefoon en wacht daar maar
 * 50 ms op (PHPBridge::consumePostBody). Komt de body later, vaak bij het eerste verzoek na het
 * laden van een pagina, dan krijgt PHP een leeg verzoek: de site antwoordt dan 422 of de
 * CSRF-controle 419, en bijvoorbeeld het opslaan van instellingen mislukt.
 *
 * resources/app-js/webview-fixes.js zet bij elk fetch()-verzoek met een body de header
 * X-UpMove-Has-Body. Komt zo'n verzoek hier leeg aan, dan is er nog niets gebeurd en antwoorden
 * we 409 met X-UpMove-Retry; het script stuurt het verzoek dan opnieuw.
 */
class RetryMissingBody
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->headers->has('X-UpMove-Has-Body')
            && ! $request->isMethod('GET')
            && ! $request->isMethod('HEAD')
            && $request->getContent() === ''
            && $request->request->count() === 0
            && $request->files->count() === 0) {
            return response()->json(['message' => 'De gegevens kwamen niet aan; opnieuw proberen.'], 409, [
                'X-UpMove-Retry' => 'body-missing',
            ]);
        }

        return $next($request);
    }
}
