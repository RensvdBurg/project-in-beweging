<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Services\ChallengeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Challenges; de regels (blokken, wissels, XP) staan in ChallengeService.
 */
class ChallengeController extends Controller
{
    public function __construct(private readonly ChallengeService $challenges) {}

    /**
     * Beschrijvingspagina van een challenge. Geopend via "Wat is dit?" op home (?from=home)?
     * Dan gaat het terug-pijltje naar home, anders naar de lijst bij Leren.
     */
    public function show(Request $request, Challenge $challenge): View
    {
        return view('challenges.show', [
            'challenge' => $challenge,
            'fromHome' => $request->query('from') === 'home',
        ]);
    }

    public function next(Request $request): RedirectResponse
    {
        return redirect()->route('home')
            ->with('challenge_notice', $this->challenges->next($request->user()));
    }

    public function complete(Request $request): RedirectResponse
    {
        return redirect()->route('home')
            ->with('challenge_completion_notice', $this->challenges->complete($request->user()));
    }
}
