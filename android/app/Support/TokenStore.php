<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Bewaart het API-token (Sanctum) van de ingelogde gebruiker op het toestel.
 *
 * Het token wordt versleuteld met Crypt. Op de telefoon maakt NativePHP per toestel een eigen
 * APP_KEY die in de Android Keystore staat, dus het bestand alleen is niets waard. (De
 * SecureStorage-plugin van NativePHP is betaald en hiervoor niet nodig.)
 */
class TokenStore
{
    private const PATH = 'api-token';

    public function get(): ?string
    {
        $disk = Storage::disk('local');

        if (! $disk->exists(self::PATH)) {
            return null;
        }

        try {
            $token = Crypt::decryptString((string) $disk->get(self::PATH));
        } catch (DecryptException) {
            // Andere APP_KEY (bijvoorbeeld na herinstalleren): opnieuw inloggen.
            $this->forget();

            return null;
        }

        return $token !== '' ? $token : null;
    }

    public function put(string $token): void
    {
        Storage::disk('local')->put(self::PATH, Crypt::encryptString($token));
    }

    public function forget(): void
    {
        Storage::disk('local')->delete(self::PATH);
    }

    public function has(): bool
    {
        return $this->get() !== null;
    }
}
