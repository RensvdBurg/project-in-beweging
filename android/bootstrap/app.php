<?php

use App\Http\Middleware\AddAppScript;
use App\Http\Middleware\CollapseDuplicateCsrfHeaders;
use App\Http\Middleware\PassThrough;
use App\Http\Middleware\RedirectIfHasApiToken;
use App\Http\Middleware\RequireApiToken;
use App\Http\Middleware\RetryMissingBody;
use App\Native\ApiException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // De routes komen van de site (routes/site.php). Hun middleware betekent in de app:
        // - auth:   er staat een API-token op het toestel;
        // - guest:  er staat nog geen token;
        // - signed: niet hier controleren, dat doet de site (de handtekening is van de site).
        $middleware->alias([
            'auth' => RequireApiToken::class,
            'guest' => RedirectIfHasApiToken::class,
            'signed' => PassThrough::class,
        ]);

        // NativePHP zet zelf ook een CSRF-header; samen met die van de pagina wordt dat
        // "token, token" (419). Zie CollapseDuplicateCsrfHeaders.
        $middleware->prepend(CollapseDuplicateCsrfHeaders::class);

        // NativePHP verliest soms de body van een fetch(); dan vraagt de app het script om het
        // verzoek opnieuw te sturen (zie RetryMissingBody en resources/app-js/webview-fixes.js).
        $middleware->prepend(RetryMissingBody::class);

        // Kleine aanpassingen voor de WebView in elke pagina (resources/app-js/webview-fixes.js).
        $middleware->web(append: [AddAppScript::class]);

        // Wachtwoordvelden nooit trimmen (spaties tellen mee), net als op de site.
        $middleware->trimStrings(except: ['password', 'confirmPassword', 'current_password', 'new_password', 'confirm_password', 'password_confirmation']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ApiException $exception, Request $request) {
            // Token verlopen of ingetrokken: terug naar het inlogscherm met de melding.
            if ($exception->isUnauthenticated()) {
                return redirect()->route('login')->with([
                    'auth_message' => $exception->getMessage(),
                    'auth_message_type' => 'error',
                    'auth_mode' => 'login',
                ]);
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 503);
            }

            // Geen verbinding of serverfout op een scherm: melding met "Opnieuw proberen".
            return response()->view('errors.api', ['message' => $exception->getMessage()], 503);
        });

        // Verlopen formulier (CSRF): zelfde meldingen als op de site.
        $exceptions->render(function (HttpException $exception, Request $request) {
            if (! $exception->getPrevious() instanceof TokenMismatchException || $request->expectsJson()) {
                return null;
            }

            return match (true) {
                $request->routeIs('challenges.next') => redirect()->route('home')
                    ->with('challenge_notice', 'Je sessie is verlopen. Ververs de pagina en probeer het opnieuw.'),
                $request->routeIs('challenges.complete') => redirect()->route('home')
                    ->with('challenge_completion_notice', 'Je sessie is verlopen. Ververs de pagina en probeer het opnieuw.'),
                $request->routeIs('account.*') => redirect()->route('account')->with([
                    'status_message' => 'Je sessie is verlopen. Vernieuw de pagina en probeer het opnieuw.',
                    'status_type' => 'error',
                ]),
                default => redirect()->route('login')->with([
                    'auth_message' => 'Je sessie is verlopen. Probeer het opnieuw.',
                    'auth_message_type' => 'error',
                    'auth_mode' => $request->routeIs('register') ? 'register' : 'login',
                ]),
            };
        });
    })->create();
