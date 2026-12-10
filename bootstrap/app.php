<?php

use App\Http\Middleware\AppBridge;
use App\Http\Middleware\UseArraySession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Symfony\Component\HttpKernel\Exception\HttpException;

// Het admin-dashboard (map admin/) laadt zijn eigen routes via Admin\AdminServiceProvider.
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // API voor de Android-app (tokens via Sanctum, geen sessie).
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // App-brug: dezelfde routes als de site onder /api/v1/app, voor de Android-app (zie
        // App\Http\Middleware\AppBridge). De namen krijgen "bridge." ervoor, zodat route('home')
        // gewoon het adres van de site blijft.
        then: function (): void {
            Route::prefix('api/v1/app')->name('bridge.')->middleware('app-bridge')->group(base_path('routes/web.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // App-brug: sessie alleen voor dit verzoek, token in plaats van cookie, geen CSRF (geen cookies).
        $middleware->group('app-bridge', [
            UseArraySession::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            AppBridge::class,
            SubstituteBindings::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));

        // Wachtwoordvelden nooit trimmen (spaties tellen mee in een wachtwoord).
        $middleware->trimStrings(except: ['password', 'confirmPassword', 'current_password', 'new_password', 'confirm_password', 'password_confirmation']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // De API geeft altijd JSON terug (ook bij 401, 404 of 429), ook als de app geen
        // "Accept: application/json" meestuurt; nooit een redirect naar /login.
        // De app-brug (api/v1/app) gedraagt zich als de site: validatiefouten worden een redirect
        // met meldingen, tenzij JavaScript om JSON vraagt.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => ($request->is('api/*') && ! $request->is('api/v1/app', 'api/v1/app/*')) || $request->expectsJson());

        // Verlopen CSRF-token: geen kale 419-pagina, maar terug met een duidelijke melding
        // (zelfde meldingen als in de vanilla PHP-versie). Laravel zet de
        // TokenMismatchException vóór deze callback om naar een HttpException (419).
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
