<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Rules\NoProfanity;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Accountinstellingen: profiel, "over mij", wachtwoord en account verwijderen.
 */
class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('settings.account', [
            'accountUser' => $request->user(),
            'statusMessage' => session('status_message', ''),
            'statusType' => session('status_type', 'success'),
            'passwordFormOpen' => (bool) session('password_form_open', false),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $input = [
            'full_name' => trim((string) $request->input('name', '')),
            'username' => trim((string) $request->input('username', '')),
            'email' => trim((string) $request->input('email', '')),
        ];

        $validator = Validator::make($input, [
            'full_name' => ['required', 'string', 'max:150', new NoProfanity],
            'username' => ['bail', 'required', 'string', 'regex:/\A[A-Za-z0-9_.-]{3,30}\z/', new NoProfanity(NoProfanity::USERNAME_MESSAGE), AuthController::uniqueIgnoringCase('username', $user->id)],
            'email' => ['bail', 'required', 'string', 'email', 'max:254', AuthController::uniqueIgnoringCase('email', $user->id)],
        ], [
            'full_name.'.NoProfanity::class => NoProfanity::NAME_MESSAGE,
            'full_name.*' => 'Vul een naam van maximaal 150 tekens in.',
            'username.required' => AuthController::USERNAME_MESSAGE,
            'username.string' => AuthController::USERNAME_MESSAGE,
            'username.regex' => AuthController::USERNAME_MESSAGE,
            'email.required' => 'Vul een geldig e-mailadres in.',
            'email.string' => 'Vul een geldig e-mailadres in.',
            'email.email' => 'Vul een geldig e-mailadres in.',
            'email.max' => 'Vul een geldig e-mailadres in.',
        ]);

        if ($validator->fails()) {
            return $this->back($validator->errors()->first(), 'error')->withInput();
        }

        $user->update($input);

        return $this->back('Je profiel is bijgewerkt.');
    }

    /**
     * "Over mij": zichtbaar op het profiel (via de ranglijst of een activiteit). Mag leeg zijn.
     */
    public function updateAboutMe(Request $request): RedirectResponse
    {
        $aboutMe = trim((string) $request->input('about_me', ''));

        if (mb_strlen($aboutMe) > 500) {
            return $this->back('Je stukje over jezelf mag maximaal 500 tekens bevatten.', 'error')
                ->withInput($request->only('about_me'));
        }

        if (NoProfanity::contains($aboutMe)) {
            return $this->back(NoProfanity::MESSAGE, 'error')->withInput($request->only('about_me'));
        }

        $request->user()->forceFill(['about_me' => $aboutMe])->save();

        return $this->back('Je stukje over jezelf is opgeslagen.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $newPassword = (string) $request->input('new_password', '');

        $error = match (true) {
            ! Hash::check((string) $request->input('current_password', ''), $user->password) => 'Je huidige wachtwoord is onjuist.',
            strlen($newPassword) < 8 || strlen($newPassword) > 72 => 'Je nieuwe wachtwoord moet minimaal 8 en maximaal 72 letters bevatten.',
            $newPassword !== (string) $request->input('confirm_password', '') => 'De nieuwe wachtwoorden komen niet overeen.',
            default => null,
        };

        if ($error !== null) {
            return $this->back($error, 'error')->with('password_form_open', true);
        }

        $user->update(['password' => $newPassword]);

        return $this->back('Je wachtwoord is gewijzigd.')->with('password_form_open', true);
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($request->input('confirm_delete') !== '1') {
            return $this->back('Bevestig dat je je account permanent wilt verwijderen.', 'error');
        }

        /** @var User $user */
        $user = $request->user();
        AuditLog::record('account_deleted', "{$user->username} heeft het eigen account verwijderd.");

        // Met een token (Android-app, via de app-brug) is er geen sessie om uit te loggen.
        if (Auth::guard() instanceof StatefulGuard) {
            Auth::logout();
        }

        $user->deleteAccount();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function back(string $message, string $type = 'success'): RedirectResponse
    {
        return redirect()->route('account')->with([
            'status_message' => $message,
            'status_type' => $type,
        ]);
    }
}
