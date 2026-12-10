<?php

namespace App\Services;

use App\Models\PushToken;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Verstuurt pushmeldingen naar de Android-app via Firebase Cloud Messaging (HTTP v1).
 *
 * Nodig: FIREBASE_CREDENTIALS in .env = pad naar de JSON-sleutel van een Firebase-serviceaccount
 * (Firebase Console → Projectinstellingen → Serviceaccounts). Zonder sleutel wordt er niets
 * verstuurd (alleen een regel in het log), zodat de site gewoon blijft werken.
 */
class PushNotificationService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /** Foutcodes van FCM waarbij het token niet meer bestaat: dan wordt het verwijderd. */
    private const INVALID_TOKEN_ERRORS = ['UNREGISTERED', 'INVALID_ARGUMENT', 'SENDER_ID_MISMATCH'];

    public function isConfigured(): bool
    {
        return $this->credentials() !== null;
    }

    /**
     * Stuurt een melding naar alle toestellen van de gebruiker.
     *
     * @param  string  $url  Relatief adres dat de app opent bij een tik op de melding.
     * @return int Aantal toestellen waarnaar de melding is verstuurd.
     */
    public function sendToUser(User $user, string $title, string $body, string $url = '/'): int
    {
        $credentials = $this->credentials();

        if ($credentials === null) {
            Log::debug('Pushmelding niet verstuurd: FIREBASE_CREDENTIALS ontbreekt.', ['user_id' => $user->id]);

            return 0;
        }

        $sent = 0;

        foreach ($user->pushTokens as $pushToken) {
            if ($this->send($credentials, $pushToken, $title, $body, $url)) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string, token_uri?: string}  $credentials
     */
    private function send(array $credentials, PushToken $pushToken, string $title, string $body, string $url): bool
    {
        try {
            $response = Http::withToken($this->accessToken($credentials))
                ->timeout(10)
                ->post("https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send", [
                    'message' => [
                        'token' => $pushToken->token,
                        'notification' => ['title' => $title, 'body' => $body],
                        // "url": de app (plugin nativephp/mobile-firebase) opent dit adres bij een tik.
                        'data' => ['url' => $url],
                        'android' => ['priority' => 'high'],
                        // iOS (APNs via Firebase): met geluid, zoals op Android.
                        'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
                    ],
                ]);
        } catch (ConnectionException|RuntimeException $exception) {
            Log::warning('Pushmelding mislukt: '.$exception->getMessage(), ['push_token_id' => $pushToken->id]);

            return false;
        }

        if ($response->successful()) {
            return true;
        }

        $errorCodes = collect($response->json('error.details', []))->pluck('errorCode')->push($response->json('error.status'));

        if ($response->status() === 404 || $errorCodes->intersect(self::INVALID_TOKEN_ERRORS)->isNotEmpty()) {
            // App verwijderd of token vernieuwd: dit token werkt nooit meer.
            $pushToken->delete();

            return false;
        }

        Log::warning('Pushmelding mislukt (HTTP '.$response->status().').', [
            'push_token_id' => $pushToken->id,
            'error' => $response->json('error.message'),
        ]);

        return false;
    }

    /**
     * OAuth-toegangstoken van Google voor het serviceaccount (JWT, RS256); 50 minuten bewaard.
     *
     * @param  array{project_id: string, client_email: string, private_key: string, token_uri?: string}  $credentials
     */
    private function accessToken(array $credentials): string
    {
        return Cache::remember('fcm-access-token:'.sha1($credentials['client_email']), 50 * 60, function () use ($credentials): string {
            $tokenUri = $credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token';
            $now = time();
            $segments = [
                $this->base64Url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                $this->base64Url((string) json_encode([
                    'iss' => $credentials['client_email'],
                    'scope' => self::SCOPE,
                    'aud' => $tokenUri,
                    'iat' => $now,
                    'exp' => $now + 3600,
                ])),
            ];

            if (! openssl_sign(implode('.', $segments), $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('De sleutel van het Firebase-serviceaccount is ongeldig.');
            }

            $segments[] = $this->base64Url($signature);

            $response = Http::asForm()->timeout(10)->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => implode('.', $segments),
            ]);

            $token = $response->json('access_token');

            if (! $response->successful() || ! is_string($token)) {
                throw new RuntimeException('Geen toegangstoken van Google (HTTP '.$response->status().').');
            }

            return $token;
        });
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string, token_uri?: string}|null
     */
    private function credentials(): ?array
    {
        $path = config('services.firebase.credentials');

        if (! is_string($path) || $path === '' || ! is_file($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);

        if (! is_array($json) || ! isset($json['project_id'], $json['client_email'], $json['private_key'])) {
            return null;
        }

        return $json;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
