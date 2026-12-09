<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuthService;
use App\Services\LoginFailure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Inloggen, registreren en uitloggen voor de Android-app. In plaats van een sessie krijgt
 * de app een token (Laravel Sanctum) dat hij meestuurt als "Authorization: Bearer …".
 * De regels (inlogbeveiliging, validatie) komen uit AuthService, net als op de website.
 */
class AuthController extends Controller
{
    /**
     * POST /api/v1/login – { login, password, device_name? }
     * "login" is het e-mailadres of de gebruikersnaam.
     */
    public function login(Request $request, AuthService $auth): JsonResponse
    {
        $result = $auth->attemptLogin(
            $this->string($request, 'login'),
            $this->string($request, 'password', trim: false),
            $request->ip(),
        );

        if ($result instanceof LoginFailure) {
            return response()->json(['message' => $result->message], $result->throttled ? 429 : 422);
        }

        AuditLog::record('login', "{$result->username} is ingelogd in de app.", $result);

        return $this->tokenResponse($request, $result);
    }

    /**
     * POST /api/v1/register – { email, username, full_name, password, password_confirmation,
     * birth_date (JJJJ-MM-DD), device_name? }
     */
    public function register(Request $request, AuthService $auth): JsonResponse
    {
        $input = [
            'email' => $this->string($request, 'email'),
            'username' => $this->string($request, 'username'),
            'full_name' => $this->string($request, 'full_name'),
            'password' => $this->string($request, 'password', trim: false),
            'password_confirmation' => $this->string($request, 'password_confirmation', trim: false),
            'birth_date' => $this->string($request, 'birth_date'),
        ];

        $validator = $auth->registrationValidator($input);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        return $this->tokenResponse($request, $auth->register($input), 201);
    }

    /**
     * POST /api/v1/logout – trekt alleen het token van dit apparaat in.
     */
    public function logout(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $user->currentAccessToken()->delete();
        AuditLog::record('logout', "{$user->username} is uitgelogd in de app.", $user);

        return response()->noContent();
    }

    /**
     * GET /api/v1/me – de ingelogde gebruiker.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    private function tokenResponse(Request $request, User $user, int $status = 200): JsonResponse
    {
        $deviceName = mb_substr($this->string($request, 'device_name'), 0, 100);
        $token = $user->createToken($deviceName !== '' ? $deviceName : 'android');

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => new UserResource($user),
        ], $status);
    }

    /**
     * Tekst uit het verzoek; een array of getal wordt geen fout maar een lege of gewone string.
     */
    private function string(Request $request, string $key, bool $trim = true): string
    {
        $value = $request->input($key, '');
        $value = is_scalar($value) ? (string) $value : '';

        return $trim ? trim($value) : $value;
    }
}
