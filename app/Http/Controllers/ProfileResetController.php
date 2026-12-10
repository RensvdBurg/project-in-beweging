<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Rules\NoProfanity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProfileResetController extends Controller
{
    public function show(string $token): Response
    {
        $record = $this->validToken($token);
        $user = $record === null ? null : User::query()->find($record->user_id);

        return response()
            ->view('auth.profile-reset', ['token' => $token, 'user' => $user], $user === null ? 410 : 200)
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function update(Request $request, string $token): RedirectResponse|Response
    {
        $record = $this->validToken($token);
        $user = $record === null ? null : User::query()->find($record->user_id);

        if ($user === null) {
            return $this->invalidLink();
        }

        $validator = Validator::make($request->all(), [
            'full_name' => ['required', 'string', 'max:150', new NoProfanity],
            'username' => ['bail', 'required', 'string', 'regex:/\A[A-Za-z0-9_.-]{3,30}\z/', new NoProfanity(NoProfanity::USERNAME_MESSAGE), AuthController::uniqueIgnoringCase('username', $user->id)],
            'email' => ['bail', 'required', 'string', 'email', 'max:254', AuthController::uniqueIgnoringCase('email', $user->id)],
            'birth_date' => ['required', 'date', 'before_or_equal:today', 'after:'.now()->subYears(110)->toDateString()],
            'about_me' => ['nullable', 'string', 'max:500', new NoProfanity],
            'password' => ['required', AuthController::passwordBytes()],
            'confirm_password' => ['required', 'same:password'],
        ], [
            'full_name.'.NoProfanity::class => NoProfanity::NAME_MESSAGE,
            'full_name.*' => 'Vul een naam van maximaal 150 tekens in.',
            'username.required' => AuthController::USERNAME_MESSAGE,
            'username.regex' => AuthController::USERNAME_MESSAGE,
            'email.required' => 'Vul een geldig e-mailadres in.',
            'email.email' => 'Vul een geldig e-mailadres in.',
            'email.max' => 'Vul een geldig e-mailadres in.',
            'birth_date.*' => 'Kies een geldige geboortedatum.',
            'about_me.max' => '"Over mij" mag maximaal 500 tekens bevatten.',
            'password.required' => AuthController::PASSWORD_MESSAGE,
            'confirm_password.required' => 'Bevestig je nieuwe wachtwoord.',
            'confirm_password.same' => 'De nieuwe wachtwoorden komen niet overeen.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('profile-reset.show', $token)
                ->withErrors($validator)
                ->withInput($request->except(['password', 'confirm_password']));
        }

        $data = $validator->validated();
        $updated = DB::transaction(function () use ($data, $token): bool {
            $reset = DB::table('profile_reset_tokens')
                ->where('token_hash', hash('sha256', $token))
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($reset === null) {
                return false;
            }

            $user = User::query()->lockForUpdate()->find($reset->user_id);

            if ($user === null) {
                return false;
            }

            $user->forceFill([
                'full_name' => trim($data['full_name']),
                'username' => trim($data['username']),
                'email' => trim($data['email']),
                'birth_date' => $data['birth_date'],
                'about_me' => trim((string) ($data['about_me'] ?? '')),
                'password' => $data['password'],
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('profile_reset_tokens')->where('user_id', $user->id)->delete();
            AuditLog::record('profile_reset', "{$user->username} heeft profielgegevens bijgewerkt via een resetlink.", $user);

            return true;
        });

        if (! $updated) {
            return $this->invalidLink();
        }

        return redirect()->route('profile-reset.complete');
    }

    private function validToken(string $token): ?object
    {
        return DB::table('profile_reset_tokens')
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->first();
    }

    private function invalidLink(): Response
    {
        return response()
            ->view('auth.profile-reset', ['token' => '', 'user' => null], 410)
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
