<?php

namespace App\Http\Controllers;

use App\Native\ApiException;
use App\Native\PushRegistration;
use App\Native\UpMoveApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Aanmelden, registreren en uitloggen in de app.
 *
 * De view (auth.login) komt 1-op-1 van de website (resources/site/views, zie
 * scripts/sync-site.php). Daarom hebben de routes dezelfde namen als op de site
 * (login, login.store, register) en krijgt de view dezelfde variabelen. De regels zelf
 * (inlogbeveiliging, validatie, meldingen) staan op de server; de app stuurt alles door.
 */
class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login', [
            'authMessage' => session('auth_message', ''),
            'authMessageType' => session('auth_message_type', 'error'),
            'activeAuthMode' => session('auth_mode', 'login'),
        ]);
    }

    public function login(Request $request, UpMoveApi $api, PushRegistration $push): RedirectResponse
    {
        try {
            $api->login($this->string($request, 'email'), $this->string($request, 'password', trim: false));
        } catch (ApiException $exception) {
            return $this->redirectWithMessage($exception->getMessage(), 'error', 'login')
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();
        $push->enroll();

        return redirect()->route('home');
    }

    public function register(Request $request, UpMoveApi $api, PushRegistration $push): RedirectResponse
    {
        // Zelfde formulier als op de site: geboortedatum in drie keuzelijsten.
        $day = filter_var($request->input('day'), FILTER_VALIDATE_INT);
        $month = filter_var($request->input('month'), FILTER_VALIDATE_INT);
        $year = filter_var($request->input('year'), FILTER_VALIDATE_INT);
        $birthDate = $day !== false && $month !== false && $year !== false && checkdate($month, $day, $year)
            ? sprintf('%04d-%02d-%02d', $year, $month, $day)
            : '';

        try {
            $api->register([
                'email' => $this->string($request, 'email'),
                'username' => $this->string($request, 'username'),
                'full_name' => $this->string($request, 'fullName'),
                'password' => $this->string($request, 'password', trim: false),
                'password_confirmation' => $this->string($request, 'confirmPassword', trim: false),
                'birth_date' => $birthDate,
            ]);
        } catch (ApiException $exception) {
            // Net als op de site: wachtwoorden nooit terugzetten, een bezet of ongeldig
            // e-mailadres of gebruikersnaam ook niet.
            $except = ['password', 'confirmPassword'];
            $field = $exception->firstErrorField();

            if (in_array($field, ['email', 'username'], true)) {
                $except[] = $field;
            }

            return $this->redirectWithMessage($exception->getMessage(), 'error', 'register')
                ->withInput($request->except($except));
        }

        $request->session()->regenerate();
        $push->enroll();

        return redirect()->route('home');
    }

    public function logout(Request $request, UpMoveApi $api): RedirectResponse
    {
        $api->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->redirectWithMessage('Je bent uitgelogd.', 'success', 'login');
    }

    private function redirectWithMessage(string $message, string $type, string $mode): RedirectResponse
    {
        return redirect()->route('login')->with([
            'auth_message' => $message,
            'auth_message_type' => $type,
            'auth_mode' => $mode,
        ]);
    }

    private function string(Request $request, string $key, bool $trim = true): string
    {
        $value = $request->input($key, '');
        $value = is_scalar($value) ? (string) $value : '';

        return $trim ? trim($value) : $value;
    }
}
