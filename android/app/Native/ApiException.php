<?php

namespace App\Native;

use RuntimeException;

/**
 * Fout van de API (of geen verbinding). De melding is Nederlands en mag zo naar de gebruiker.
 */
class ApiException extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors  Validatiefouten per veld (zoals de API ze geeft).
     */
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly array $errors = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    /** Token ongeldig of verlopen: opnieuw inloggen. */
    public function isUnauthenticated(): bool
    {
        return $this->status === 401;
    }

    /** Het eerste veld met een validatiefout, of null. */
    public function firstErrorField(): ?string
    {
        $field = array_key_first($this->errors);

        return is_string($field) ? $field : null;
    }
}
