<?php

namespace App\Services;

/**
 * Mislukte inlogpoging (zie AuthService::attemptLogin()).
 */
final readonly class LoginFailure
{
    public function __construct(
        public string $message,
        /** Te veel pogingen: de API geeft dan 429 terug. */
        public bool $throttled = false,
    ) {}
}
