<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Inloggen, registreren en uitloggen (één pagina met twee panelen).
 */
class AuthController extends Controller
{
    /** Maximaal 5 mislukte pogingen per account en 30 per IP-adres, per 15 minuten. */
    private const MAX_ATTEMPTS_PER_ACCOUNT = 5;

    private const MAX_ATTEMPTS_PER_IP = 30;

    private const ATTEMPT_WINDOW_SECONDS = 900;

    public const USERNAME_MESSAGE = 'Je gebruikersnaam moet 3 tot 30 tekens bevatten (letters, cijfers, punt, streepje of underscore).';

    public const TAKEN_MESSAGE = 'Dit e-mailadres of deze gebruikersnaam is al in gebruik.';

    public const PASSWORD_MESSAGE = 'Kies een wachtwoord van minimaal 8 en maximaal 72 letters.';

    public function showLogin(): View
    {
        return view('auth.login', [
            'authMessage' => session('auth_message', ''),
            'authMessageType' => session('auth_message_type', 'error'),
            'activeAuthMode' => session('auth_mode', 'login'),
        ]);
    }

    /**
     * Inloggen met e-mailadres óf gebruikersnaam (hoofdletters maken niet uit).
     */
    public function login(Request $request): RedirectResponse
    {
        $identifier = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if ($identifier === '' || $password === '') {
            return $this->loginFailed($request, 'Vul je e-mailadres of gebruikersnaam en je wachtwoord in.');
        }

        $limits = [
            'login:account:'.sha1(mb_strtolower($identifier)) => self::MAX_ATTEMPTS_PER_ACCOUNT,
            'login:ip:'.$request->ip() => self::MAX_ATTEMPTS_PER_IP,
        ];

        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
                $unit = $minutes === 1 ? 'minuut' : 'minuten';

                return $this->loginFailed($request, "Te veel inlogpogingen. Probeer het over {$minutes} {$unit} opnieuw.");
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

            return $this->loginFailed($request, 'E-mailadres/gebruikersnaam of wachtwoord is onjuist.');
        }

        RateLimiter::clear(array_key_first($limits));

        Auth::login($user);
        $request->session()->regenerate();
        AuditLog::record('login', "{$user->username} is ingelogd.", $user);

        return redirect()->route('home');
    }

    public function register(Request $request): RedirectResponse
    {
        $day = filter_var($request->input('day'), FILTER_VALIDATE_INT);
        $month = filter_var($request->input('month'), FILTER_VALIDATE_INT);
        $year = filter_var($request->input('year'), FILTER_VALIDATE_INT);
        $birthDate = $day !== false && $month !== false && $year !== false && checkdate($month, $day, $year)
            ? sprintf('%04d-%02d-%02d', $year, $month, $day)
            : '';

        $input = [
            'email' => trim((string) $request->input('email', '')),
            'username' => trim((string) $request->input('username', '')),
            'full_name' => trim((string) $request->input('fullName', '')),
            'password' => (string) $request->input('password', ''),
            'password_confirmation' => (string) $request->input('confirmPassword', ''),
            'birth_date' => $birthDate,
        ];

        $validator = Validator::make($input, [
            // Bij registreren bewust niet zeggen wélke van de twee al bestaat.
            'email' => ['bail', 'required', 'string', 'email', 'max:254', self::uniqueIgnoringCase('email', message: self::TAKEN_MESSAGE)],
            'username' => ['bail', 'required', 'string', 'regex:/\A[A-Za-z0-9_.-]{3,30}\z/', self::uniqueIgnoringCase('username', message: self::TAKEN_MESSAGE)],
            'full_name' => ['required', 'string', 'max:150'],
            'password' => ['bail', 'required', self::passwordBytes()],
            'password_confirmation' => ['same:password'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.now()->subYears(110)->toDateString()],
        ], [
            'email.required' => 'Vul een geldig e-mailadres in.',
            'email.string' => 'Vul een geldig e-mailadres in.',
            'email.email' => 'Vul een geldig e-mailadres in.',
            'email.max' => 'Vul een geldig e-mailadres in.',
            'username.required' => self::USERNAME_MESSAGE,
            'username.string' => self::USERNAME_MESSAGE,
            'username.regex' => self::USERNAME_MESSAGE,
            'full_name.*' => 'Vul een naam van maximaal 150 tekens in.',
            'password.required' => self::PASSWORD_MESSAGE,
            'password_confirmation.same' => 'Wachtwoorden komen niet overeen.',
            'birth_date.*' => 'Kies een geldige geboortedatum.',
        ]);

        if ($validator->fails()) {
            // Wachtwoorden nooit terugzetten; een bezet of ongeldig e-mailadres of gebruikersnaam
            // ook niet, zodat de gebruiker direct ziet welk veld opnieuw moet.
            $field = (string) array_key_first($validator->errors()->messages());
            $except = ['password', 'confirmPassword'];

            if (in_array($field, ['email', 'username'], true)) {
                $except[] = $field;
            }

            return $this->redirectWithMessage($validator->errors()->first(), 'error', 'register')
                ->withInput($request->except($except));
        }

        $user = User::query()->create([
            'email' => $input['email'],
            'username' => $input['username'],
            'full_name' => $input['full_name'],
            'password' => $input['password'],
            'birth_date' => $input['birth_date'],
        ]);

        AuditLog::record('register', "{$user->username} heeft een account aangemaakt.", $user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            AuditLog::record('logout', "{$user->username} is uitgelogd.", $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->redirectWithMessage('Je bent uitgelogd.', 'success', 'login');
    }

    /**
     * Bcrypt kapt af na 72 bytes; daarom tellen we bytes.
     */
    public static function passwordBytes(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || strlen($value) < 8 || strlen($value) > 72) {
                $fail(self::PASSWORD_MESSAGE);
            }
        };
    }

    /**
     * Uniek zonder op hoofdletters te letten: "Sanne" mag niet bestaan naast "sanne".
     */
    public static function uniqueIgnoringCase(string $column, ?int $ignoreId = null, ?string $message = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($column, $ignoreId, $message): void {
            $taken = User::query()
                ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
                ->whereRaw("LOWER({$column}) = ?", [mb_strtolower(trim((string) $value))])
                ->exists();

            if ($taken) {
                $fail($message ?? ($column === 'email' ? 'Dit e-mailadres is al in gebruik.' : 'Deze gebruikersnaam is al in gebruik.'));
            }
        };
    }

    private function loginFailed(Request $request, string $message): RedirectResponse
    {
        return $this->redirectWithMessage($message, 'error', 'login')->withInput($request->only('email'));
    }

    private function redirectWithMessage(string $message, string $type, string $mode): RedirectResponse
    {
        return redirect()->route('login')->with([
            'auth_message' => $message,
            'auth_message_type' => $type,
            'auth_mode' => $mode,
        ]);
    }
}
