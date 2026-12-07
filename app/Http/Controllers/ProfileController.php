<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\User;
use App\Services\FriendService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Profiel van een gebruiker, te openen via de ranglijst of een activiteit op home.
 */
class ProfileController extends Controller
{
    public const PER_PAGE = 5;

    public function show(Request $request, User $user, FriendService $friends): View|RedirectResponse
    {
        // Waar kwam je vandaan? Bepaalt waar "terug" naartoe gaat.
        $from = in_array($request->query('from'), ['home', 'vrienden'], true) ? $request->query('from') : 'ranglijst';

        $activities = Activity::query()
            ->whereBelongsTo($user)
            ->forFeed($request->user())
            ->paginate(self::PER_PAGE, pageName: 'activity_page')
            ->withQueryString()
            ->fragment('profile-activities-title');

        // Te hoog paginanummer? Dan naar de laatste pagina.
        if ($activities->isEmpty() && $activities->currentPage() > 1) {
            return redirect()->route('profile.show', [
                'user' => $user->id,
                'from' => $from,
                'activity_page' => $activities->lastPage(),
            ]);
        }

        return view('profile.show', [
            'profile' => $user,
            'profileRank' => $user->leaderboardRank(),
            'activities' => $activities,
            'returnToHome' => $from === 'home',
            'from' => $from,
            'friendStatus' => $friends->status($request->user(), $user),
            'friendMessage' => session('friend_status', ''),
            'openComments' => (int) session('open_comments', 0),
            'openReply' => (int) session('open_reply', 0),
            'commentError' => session('comment_error', ''),
        ]);
    }
}
