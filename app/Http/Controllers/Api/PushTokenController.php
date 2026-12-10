<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Pushmeldingen: de app meldt het FCM-token van het toestel aan of af.
 * Wanneer er iets wordt verstuurd, bepaalt App\Services\PushNotificationService.
 */
class PushTokenController extends Controller
{
    /**
     * POST /api/v1/push-token – { token, platform? }
     * Hetzelfde token bij een andere gebruiker (ander account op hetzelfde toestel) verhuist mee.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['sometimes', 'string', 'in:android,ios'],
        ], [
            'token.*' => 'Ongeldig pushtoken.',
            'platform.*' => 'Ongeldig platform.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        /** @var User $user */
        $user = $request->user();
        $accessToken = $user->currentAccessToken();

        PushToken::query()->updateOrCreate(
            ['token' => $validator->validated()['token']],
            [
                'user_id' => $user->id,
                'personal_access_token_id' => $accessToken instanceof PersonalAccessToken ? $accessToken->id : null,
                'platform' => $validator->validated()['platform'] ?? 'android',
            ],
        );

        return response()->json(['message' => 'Pushmeldingen staan aan op dit toestel.']);
    }

    /**
     * DELETE /api/v1/push-token – { token }: geen meldingen meer op dit toestel.
     */
    public function destroy(Request $request): Response
    {
        $token = $request->input('token');

        if (is_string($token) && $token !== '') {
            $request->user()->pushTokens()->where('token', $token)->delete();
        }

        return response()->noContent();
    }
}
