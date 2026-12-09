<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\RedirectIfHasApiToken;
use App\Http\Middleware\RequireApiToken;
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
        // Ingelogd = er staat een API-token op het toestel (geen Laravel-gebruikers in de app).
        $middleware->alias([
            'token' => RequireApiToken::class,
            'token.guest' => RedirectIfHasApiToken::class,
        ]);

        // Wachtwoordvelden nooit trimmen (spaties tellen mee), net als op de site.
        $middleware->trimStrings(except: ['password', 'confirmPassword']);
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

            // Geen verbinding of serverfout op een scherm: melding met "Opnieuw proberen".
            return response()->view('errors.api', ['message' => $exception->getMessage()], 503);
        });

        // Verlopen formulier (CSRF): terug naar inloggen met een duidelijke melding.
        $exceptions->render(function (HttpException $exception, Request $request) {
            if (! $exception->getPrevious() instanceof TokenMismatchException) {
                return null;
            }

            return redirect()->route('login')->with([
                'auth_message' => 'Je sessie is verlopen. Probeer het opnieuw.',
                'auth_message_type' => 'error',
                'auth_mode' => $request->routeIs('register') ? 'register' : 'login',
            ]);
        });
    })->create();
