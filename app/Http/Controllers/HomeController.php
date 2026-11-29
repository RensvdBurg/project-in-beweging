<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Challenge;
use App\Models\User;
use App\Services\ChallengeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Het hoofdscherm met de tabbladen home, ranglijst en leren.
 */
class HomeController extends Controller
{
    /** Aantal community-activiteiten op home (daarna: "Bekijk alles"). */
    private const FEED_SIZE = 5;

    /** Aantal gebruikers op de ranglijst. */
    private const TOP = 10;

    public function __invoke(Request $request, ChallengeService $challenges): View
    {
        /** @var User $user */
        $user = $request->user();
        $current = $challenges->current($user);

        return view('home', [
            'user' => $user,
            'reminderMinutes' => $user->preferences()['frequency'],
            'selectedChallenge' => $current['challenge'],
            'challengeCompleted' => $current['completed'],
            'noDifferentChallengeAvailable' => $current['noDifferentAvailable'],
            'challengeChangeAt' => $challenges->nextChangeAt(),
            'challengeChangesRemaining' => $challenges->changesRemaining($user),
            'challengeNotice' => session('challenge_notice', ''),
            'challengeCompletionNotice' => session('challenge_completion_notice', ''),
            'communityActivities' => Activity::query()->forFeed($user)->limit(self::FEED_SIZE)->get(),
            'communityActivityCount' => Activity::query()->count(),
            'openComments' => (int) session('open_comments', 0),
            'commentError' => session('comment_error', ''),
            // Ranglijst: top 10 en de eigen positie (die kan buiten de top 10 vallen).
            'rankings' => User::query()->leaderboard()->limit(self::TOP)->get(),
            'currentUserRank' => $user->leaderboardRank(),
            // Leren: alle challenges op volgorde van ID.
            'challenges' => Challenge::query()->orderBy('id')->get(),
            'screen' => $request->query('screen', 'home'),
            // Terug van een beschrijvingspagina: de slide-overgang de andere kant op.
            'learnTransitionBack' => $request->query('screen') === 'leren' && $request->query('transition') === 'back',
        ]);
    }
}
