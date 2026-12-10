<?php

namespace App\Native;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Alle verkeer met de API van de website (zie docs/08-api.md in de map erboven).
 * Controllers praten nooit zelf met Http, alleen via deze klasse.
 */
class UpMoveApi
{
    public function __construct(private readonly TokenStore $tokens) {}

    /**
     * Inloggen; bewaart het token op het toestel.
     *
     * @return array<string, mixed> De gebruiker.
     */
    public function login(string $login, string $password): array
    {
        $data = $this->send('post', '/login', [
            'login' => $login,
            'password' => $password,
            'device_name' => $this->deviceName(),
        ], authenticated: false);

        $this->tokens->put((string) $data['token']);

        return $data['user'];
    }

    /**
     * Account aanmaken; bewaart het token op het toestel.
     *
     * @param  array{email: string, username: string, full_name: string, password: string, password_confirmation: string, birth_date: string}  $input
     * @return array<string, mixed> De gebruiker.
     */
    public function register(array $input): array
    {
        $data = $this->send('post', '/register', [...$input, 'device_name' => $this->deviceName()], authenticated: false);

        $this->tokens->put((string) $data['token']);

        return $data['user'];
    }

    /**
     * De ingelogde gebruiker.
     *
     * @return array<string, mixed>
     */
    public function me(): array
    {
        return $this->send('get', '/me')['data'];
    }

    /**
     * Uitloggen: token op de server intrekken en hier vergeten. Lukt de server niet (geen
     * verbinding), dan is de gebruiker op dit toestel toch uitgelogd; het token verloopt vanzelf.
     */
    public function logout(): void
    {
        try {
            $this->send('post', '/logout');
        } catch (ApiException) {
            // Negeren: lokaal uitloggen gaat altijd door.
        } finally {
            $this->tokens->forget();
        }
    }

    /**
     * FCM-token van dit toestel aanmelden voor pushmeldingen (zie App\Native\PushRegistration).
     */
    public function registerPushToken(string $token): void
    {
        $this->send('post', '/push-token', ['token' => $token, 'platform' => 'android']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, array $data = [], bool $authenticated = true): array
    {
        $request = $this->request();

        if ($authenticated) {
            $token = $this->tokens->get();

            if ($token === null) {
                throw new ApiException('Je bent niet ingelogd.', 401);
            }

            $request = $request->withToken($token);
        }

        try {
            /** @var Response $response */
            $response = $request->{$method}($path, $data);
        } catch (ConnectionException $exception) {
            throw new ApiException('Geen verbinding met UpMove. Controleer je internet en probeer het opnieuw.', previous: $exception);
        }

        if ($response->status() === 401 && $authenticated) {
            // Token verlopen of ingetrokken (bijvoorbeeld na een nieuw wachtwoord).
            $this->tokens->forget();

            throw new ApiException('Je bent uitgelogd. Log opnieuw in.', 401);
        }

        if ($response->failed()) {
            throw new ApiException(
                (string) ($response->json('message') ?: 'Er ging iets mis. Probeer het later opnieuw.'),
                $response->status(),
                (array) $response->json('errors', []),
            );
        }

        return (array) $response->json();
    }

    private function request(): PendingRequest
    {
        $url = (string) config('upmove.api_url');

        // Wachtwoorden en tokens nooit onversleuteld over internet; http mag alleen lokaal.
        if (app()->isProduction() && ! str_starts_with($url, 'https://')) {
            throw new ApiException('De app is verkeerd ingesteld (geen beveiligde verbinding).');
        }

        return Http::baseUrl($url)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('upmove.timeout'));
    }

    private function deviceName(): string
    {
        return 'UpMove Android';
    }
}
