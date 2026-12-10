<?php

namespace App\Services;

use App\Http\Controllers\AuthController;
use App\Models\AuditLog;
use App\Models\User;
use App\Rules\NoProfanity;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;

/**
 * Inloggen en registreren: gedeeld door de website (AuthController, sessie) en de API
 * (Api\AuthController, tokens voor de Android-app), zodat de regels op één plek staan.
 */
class AuthService
{
    /** Maximaal 5 mislukte pogingen per account en 30 per IP-adres, per 15 minuten. */
    private const MAX_ATTEMPTS_PER_ACCOUNT = 5;

    private const MAX_ATTEMPTS_PER_IP = 30;

    private const ATTEMPT_WINDOW_SECONDS = 900;

    /**
     * Controleert e-mailadres óf gebruikersnaam (hoofdletters maken niet uit) en wachtwoord,
     * met de inlogbeveiliging per account en per IP-adres.
     *
     * @return User|LoginFailure De gebruiker, of de fout met de melding voor de gebruiker.
     */
    public function attemptLogin(string $identifier, string $password, ?string $ip): User|LoginFailure
    {
        $identifier = trim($identifier);

        if ($identifier === '' || $password === '') {
            return new LoginFailure('Vul je e-mailadres of gebruikersnaam en je wachtwoord in.');
        }

        $limits = [
            'login:account:'.sha1(mb_strtolower($identifier)) => self::MAX_ATTEMPTS_PER_ACCOUNT,
            'login:ip:'.$ip => self::MAX_ATTEMPTS_PER_IP,
        ];

        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
                $unit = $minutes === 1 ? 'minuut' : 'minuten';

                return new LoginFailure("Te veel inlogpogingen. Probeer het over {$minutes} {$unit} opnieuw.", throttled: true);
            }
        }

        $lowered = mb_strtolower($identifier);
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$lowered])
            ->orWhereRaw('LOWER(username) = ?', [$lowered])
            ->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            foreach (array_keys($limits) as $key) {
                RateLimiter::hit($key, self::ATTEMPT_WINDOW_SECONDS);
            }

            AuditLog::record('login_failed', 'Mislukte inlogpoging voor "'.mb_substr($identifier, 0, 100).'".', $user);

            return new LoginFailure('E-mailadres/gebruikersnaam of wachtwoord is onjuist.');
        }

        RateLimiter::clear(array_key_first($limits));

        return $user;
    }

    /**
     * Validator voor een nieuw account.
     *
     * @param  array{email: string, username: string, full_name: string, password: string, password_confirmation: string, birth_date: string}  $input
     */
    public function registrationValidator(array $input): ValidatorInstance
    {
        return Validator::make($input, [
            // Bij registreren bewust niet zeggen wélke van de twee al bestaat.
            'email' => ['bail', 'required', 'string', 'email', 'max:254', AuthController::uniqueIgnoringCase('email', message: AuthController::TAKEN_MESSAGE)],
            'username' => ['bail', 'required', 'string', 'regex:/\A[A-Za-z0-9_.-]{3,30}\z/', new NoProfanity(NoProfanity::USERNAME_MESSAGE), AuthController::uniqueIgnoringCase('username', message: AuthController::TAKEN_MESSAGE)],
            'full_name' => ['required', 'string', 'max:150', new NoProfanity],
            'password' => ['bail', 'required', AuthController::passwordBytes()],
            'password_confirmation' => ['same:password'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.now()->subYears(110)->toDateString()],
        ], [
            'email.required' => 'Vul een geldig e-mailadres in.',
            'email.string' => 'Vul een geldig e-mailadres in.',
            'email.email' => 'Vul een geldig e-mailadres in.',
            'email.max' => 'Vul een geldig e-mailadres in.',
            'username.required' => AuthController::USERNAME_MESSAGE,
            'username.string' => AuthController::USERNAME_MESSAGE,
            'username.regex' => AuthController::USERNAME_MESSAGE,
            'full_name.'.NoProfanity::class => NoProfanity::NAME_MESSAGE,
            'full_name.*' => 'Vul een naam van maximaal 150 tekens in.',
            'password.required' => AuthController::PASSWORD_MESSAGE,
            'password_confirmation.same' => 'Wachtwoorden komen niet overeen.',
            'birth_date.*' => 'Kies een geldige geboortedatum.',
        ]);
    }

    /**
     * Maakt het account aan (na registrationValidator()).
     *
     * @param  array{email: string, username: string, full_name: string, password: string, birth_date: string}  $input
     */
    public function register(array $input): User
    {
        $user = User::query()->create([
            'email' => $input['email'],
            'username' => $input['username'],
            'full_name' => $input['full_name'],
            'password' => $input['password'],
            'birth_date' => $input['birth_date'],
        ]);

        AuditLog::record('register', "{$user->username} heeft een account aangemaakt.", $user);

        // Opnieuw laden: standaardwaarden uit de database (xp = 0, about_me = '') staan dan in het model.
        return $user->refresh();
    }
}
