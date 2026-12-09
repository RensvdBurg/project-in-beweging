<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        // Views van de website (gekopieerd door scripts/sync-site.php). Een view met dezelfde
        // naam in resources/views van de app gaat voor (bijvoorbeeld layouts.app).
        View::addLocation(resource_path('site/views'));
    }
}
