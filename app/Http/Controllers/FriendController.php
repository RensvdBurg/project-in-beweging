<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FriendService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Vrienden: overzicht, zoeken, verzoeken sturen/accepteren en verwijderen.
 * De regels staan in FriendService.
 */
class FriendController extends Controller
{
    public function __construct(private readonly FriendService $friends) {}

    public function index(Request $request): View
    {
        /** @var User $me */
        $me = $request->user();
        $search = trim((string) $request->query('q', ''));
        $results = mb_strlen($search) >= 2 ? $this->friends->search($me, $search) : collect();

        return view('friends.index', [
            'friends' => $this->friends->friends($me),
            'incoming' => $this->friends->incoming($me),
            'outgoing' => $this->friends->outgoing($me),
            'search' => $search,
            'results' => $results,
            'resultStatuses' => $this->friends->statuses($me, $results),
            'statusMessage' => session('friend_status', ''),
        ]);
    }

    /**
     * Verzoek sturen (of accepteren als de ander jou al een verzoek stuurde).
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        return $this->back($this->friends->request($request->user(), $user));
    }

    public function accept(Request $request, User $user): RedirectResponse
    {
        return $this->back($this->friends->accept($request->user(), $user));
    }

    /**
     * Vriend verwijderen, verzoek weigeren of eigen verzoek annuleren.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        return $this->back($this->friends->remove($request->user(), $user));
    }

    /**
     * Terug naar de pagina waar op de knop is gedrukt (vriendenpagina of profiel).
     */
    private function back(string $message): RedirectResponse
    {
        return redirect()->back(fallback: route('friends.index'))->with('friend_status', $message);
    }
}
