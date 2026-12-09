<?php

namespace Admin;

use Admin\Console\MakeAdminCommand;
use Admin\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Het admin-dashboard als losse module: alles staat in de map admin/
 * (controllers, validatie, middleware, commando, routes, views, css en js).
 *
 * Gedeeld met de site zijn alleen de modellen (app/Models) en ChallengeService:
 * dat is de database, en die hoort bij allebei.
 */
class AdminServiceProvider extends ServiceProvider
{
    public function boot(Router $router): void
    {
        // Views als admin::dashboard, admin::users.index, …
        $this->loadViewsFrom(__DIR__.'/resources/views', 'admin');

        // Alleen beheerders (users.is_admin) komen erin.
        $router->aliasMiddleware('admin', EnsureUserIsAdmin::class);

        // Routes: prefix /admin, namen admin.*, alleen voor ingelogde beheerders.
        Route::middleware(['web', 'auth', 'admin'])
            ->prefix('admin')
            ->name('admin.')
            ->group(__DIR__.'/routes.php');

        // Dezelfde routes voor de Android-app (app-brug, zie App\Http\Middleware\AppBridge en
        // docs/09-android-app.md): de app tekent de admin-views zelf, deze routes leveren de gegevens.
        Route::middleware(['app-bridge', 'auth', 'admin'])
            ->prefix('api/v1/app/admin')
            ->name('bridge.admin.')
            ->group(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([MakeAdminCommand::class]);
        }
    }
}
