<?php

namespace App\Http\Controllers;

use App\Support\UserSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * De instellingen staan per gebruiker in de database (users.settings);
     * resources/js/settings-page.js laadt ze uit data-settings en slaat elke
     * wijziging op via settings.update.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('settings.index', [
            'user' => $user,
            // null = nog nooit opgeslagen: de pagina neemt dan de instellingen uit
            // localStorage over (van vóór de database) en slaat ze direct op.
            'settings' => $user->settings !== null ? $user->preferences() : null,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'frequency' => ['required', 'integer', Rule::in(UserSettings::FREQUENCIES)],
            'dailyGoal' => ['required', 'integer', 'between:1,30'],
            'darkMode' => ['required', 'boolean:strict'],
            'workOnly' => ['required', 'boolean:strict'],
            'workStart' => ['required', 'date_format:H:i'],
            'workEnd' => ['required', 'date_format:H:i'],
            'workDays' => ['required', 'array', 'min:1', 'max:7'],
            'workDays.*' => ['integer', 'between:0,6', 'distinct'],
            'workSchedule' => ['sometimes', 'array', 'size:7'],
            'workSchedule.*.start' => ['required_with:workSchedule', 'date_format:H:i'],
            'workSchedule.*.end' => ['required_with:workSchedule', 'date_format:H:i'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $settings = UserSettings::normalize($validator->validated());
        $request->user()->forceFill(['settings' => $settings])->save();

        return response()->json(['settings' => $settings]);
    }
}
