<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuthService;
use App\Services\LoginFailure;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Inloggen, registreren en uitloggen (één pagina met twee panelen). De regels staan in
 * AuthService (gedeeld met de API).
 */
class AuthController extends Controller
{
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
    public function login(Request $request, AuthService $auth): RedirectResponse
    {
        $result = $auth->attemptLogin(
            (string) $request->input('email', ''),
            (string) $request->input('password', ''),
            $request->ip(),
        );

        if ($result instanceof LoginFailure) {
            return $this->loginFailed($request, $result->message);
        }

        Auth::login($result);
        $request->session()->regenerate();
        AuditLog::record('login', "{$result->username} is ingelogd.", $result);

        return redirect()->route('home');
    }

    public function register(Request $request, AuthService $auth): RedirectResponse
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

        $validator = $auth->registrationValidator($input);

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

        $user = $auth->register($input);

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
