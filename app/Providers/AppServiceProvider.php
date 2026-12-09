<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // API (routes/api.php): ingelogd 120 verzoeken per minuut per gebruiker.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by('api:user:'.$request->user()?->id));

        // Inloggen/registreren via de API: 10 per minuut per IP-adres (bovenop de
        // inlogbeveiliging per account in AuthService).
        RateLimiter::for('api-guest', fn (Request $request) => Limit::perMinute(10)->by('api:guest:'.$request->ip()));
    }
}
