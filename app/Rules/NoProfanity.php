<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Weigert tekst met scheldwoorden (lijst in config/profanity.php).
 *
 * Gebruik: 'body' => ['required', 'string', new NoProfanity]. Staat er in de meldingen van de
 * validator een jokerteken voor het veld ('veld.*'), zet dan 'veld.'.NoProfanity::class ervóór,
 * anders wint de melding van het jokerteken.
 */
class NoProfanity implements ValidationRule
{
    public const MESSAGE = 'Je tekst bevat woorden die niet zijn toegestaan. Pas je tekst aan.';

    public const NAME_MESSAGE = 'Je naam bevat woorden die niet zijn toegestaan.';

    public const USERNAME_MESSAGE = 'Je gebruikersnaam bevat woorden die niet zijn toegestaan.';

    /**
     * Cijfers en tekens die vaak in plaats van letters worden gebruikt.
     */
    private const LOOKALIKES = [
        '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't',
        '@' => 'a', '$' => 's', '!' => 'i',
    ];

    /**
     * @var array{words: array<string, true>, fragments: list<string>}|null
     */
    private static ?array $lists = null;

    public function __construct(private readonly string $message = self::MESSAGE) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && self::contains($value)) {
            $fail($this->message);
        }
    }

    /**
     * Bevat de tekst een woord van de lijst?
     */
    public static function contains(string $text): bool
    {
        $lists = self::lists();
        $lower = Str::lower(Str::ascii($text));

        foreach ([$lower, strtr($lower, self::LOOKALIKES)] as $variant) {
            foreach (explode(' ', self::normalize($variant)) as $word) {
                if ($word === '') {
                    continue;
                }

                if (isset($lists['words'][$word])) {
                    return true;
                }

                foreach ($lists['fragments'] as $fragment) {
                    if (str_contains($word, $fragment)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Alleen letters en cijfers, de rest wordt een spatie; herhaalde letters worden één letter.
     */
    private static function normalize(string $text): string
    {
        $text = (string) preg_replace('/[^a-z0-9]+/', ' ', $text);

        return trim((string) preg_replace('/([a-z])\1+/', '$1', $text));
    }

    /**
     * @return array{words: array<string, true>, fragments: list<string>}
     */
    private static function lists(): array
    {
        return self::$lists ??= [
            'words' => array_fill_keys(
                array_map(self::normalize(...), config('profanity.words', [])),
                true,
            ),
            'fragments' => array_values(array_filter(
                array_map(self::normalize(...), config('profanity.fragments', [])),
            )),
        ];
    }
}
