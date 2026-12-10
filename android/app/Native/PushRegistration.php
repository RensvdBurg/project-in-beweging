<?php

namespace App\Native;

use Illuminate\Support\Facades\Log;
use Native\Mobile\Events\PushNotification\TokenGenerated;
use Native\Mobile\Facades\PushNotifications;
use Throwable;

/**
 * Pushmeldingen aanzetten op dit toestel.
 *
 * enroll() vraagt (Android 13+) toestemming en laat Firebase een token maken; NativePHP stuurt dat
 * daarna als TokenGenerated-event, en tokenGenerated() geeft het door aan de site (POST /push-token).
 * Wanneer er iets wordt verstuurd, bepaalt de site (App\Services\PushScheduleService daar).
 *
 * Werkt alleen met de plugin nativephp/mobile-firebase en google-services.json in deze map (zie
 * docs/09-android-app.md). Zonder plugin of buiten de telefoon (browser) gebeurt er niets.
 * Uitloggen trekt het API-token in; de site verwijdert dan ook het pushtoken.
 */
class PushRegistration
{
    public function __construct(private readonly UpMoveApi $api) {}

    /**
     * Na inloggen/registreren: toestemming vragen (als dat nog niet is gebeurd) en aanmelden.
     */
    public function enroll(): void
    {
        if (! function_exists('nativephp_call')) {
            return;
        }

        try {
            if (PushNotifications::checkPermission() === 'denied') {
                return; // Geweigerd: niet blijven vragen; de gebruiker kan het aanzetten in Android.
            }

            PushNotifications::enroll();
        } catch (Throwable $exception) {
            Log::info('Pushmeldingen niet beschikbaar: '.$exception->getMessage());
        }
    }

    /**
     * Bij het openen van de app: een (vernieuwd) token opnieuw aanmelden, zonder iets te vragen.
     */
    public function refresh(): void
    {
        if (! function_exists('nativephp_call')) {
            return;
        }

        try {
            if (PushNotifications::checkPermission() === 'granted') {
                PushNotifications::enroll();
            }
        } catch (Throwable $exception) {
            Log::info('Pushmeldingen niet beschikbaar: '.$exception->getMessage());
        }
    }

    /**
     * Listener voor TokenGenerated (geregistreerd in AppServiceProvider).
     */
    public function tokenGenerated(TokenGenerated $event): void
    {
        if ($event->token === '') {
            return;
        }

        try {
            $this->api->registerPushToken($event->token);
        } catch (ApiException $exception) {
            // Niet ingelogd of geen verbinding: bij de volgende start opnieuw (refresh()).
            Log::info('Pushtoken niet aangemeld: '.$exception->getMessage());
        }
    }
}
