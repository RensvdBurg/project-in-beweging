<?php

namespace App\Providers;

use App\Native\PushRegistration;
use App\Native\TokenStore;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Native\Mobile\Events\App\AppForegrounded;
use Native\Mobile\Events\PushNotification\TokenGenerated;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Eigen views van de app (bijvoorbeeld errors.api) naast de views van de site.
        View::addLocation(resource_path('app-views'));

        // Views van het admin-dashboard (admin::…), gekopieerd van de site door scripts/sync-site.php.
        View::addNamespace('admin', base_path('admin/resources/views'));

        // auth()->user() in de views = de gebruiker die de app-brug meestuurt (App\Native\Bridge).
        // Zonder brug-antwoord (inlogscherm) is er niemand ingelogd.
        Auth::viaRequest('upmove-bridge', fn () => null);

        // Pushmeldingen (App\Native\PushRegistration): token doorgeven aan de site, en bij
        // terugkeer in de app een vernieuwd token opnieuw aanmelden (alleen als iemand is ingelogd).
        Event::listen(TokenGenerated::class, [PushRegistration::class, 'tokenGenerated']);
        Event::listen(AppForegrounded::class, function (): void {
            if (app(TokenStore::class)->has()) {
                app(PushRegistration::class)->refresh();
            }
        });
    }
}
