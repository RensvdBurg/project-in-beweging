<?php

namespace Admin\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Friendship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Alle vriendschappen en openstaande vriendschapsverzoeken bekijken en verwijderen.
 */
class FriendshipController
{
    private const PER_PAGE = 20;

    /** Filter op status: '' = alles. */
    public const STATUSES = [
        Friendship::ACCEPTED => 'Vrienden',
        Friendship::PENDING => 'Openstaande verzoeken',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $status = array_key_exists($status, self::STATUSES) ? $status : '';

        $friendships = Friendship::query()
            ->with(['sender:id,username,full_name,xp', 'receiver:id,username,full_name,xp'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.mb_strtolower($search).'%';
                $matches = fn ($query) => $query
                    ->whereRaw('LOWER(username) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(full_name) LIKE ?', [$like]);

                $query->where(fn ($query) => $query
                    ->whereHas('sender', $matches)
                    ->orWhereHas('receiver', $matches));
            })
            ->latest('updated_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin::friendships.index', [
            'friendships' => $friendships,
            'search' => $search,
            'status' => $status,
            'statuses' => self::STATUSES,
            'acceptedCount' => Friendship::query()->where('status', Friendship::ACCEPTED)->count(),
            'pendingCount' => Friendship::query()->where('status', Friendship::PENDING)->count(),
        ]);
    }

    /**
     * Vriendschap of verzoek verwijderen (de gebruikers zijn daarna geen vrienden meer).
     */
    public function destroy(Request $request, Friendship $friendship): RedirectResponse
    {
        $friendship->loadMissing(['sender:id,username', 'receiver:id,username']);
        $sender = $friendship->sender->username ?? 'onbekend';
        $receiver = $friendship->receiver->username ?? 'onbekend';
        $what = $friendship->status === Friendship::ACCEPTED ? 'de vriendschap' : 'het vriendschapsverzoek';

        $friendship->delete();

        AuditLog::record('admin_friendship_deleted', "{$request->user()->username} heeft {$what} tussen {$sender} en {$receiver} verwijderd.", $request->user());

        return back()->with('admin_status', ucfirst($what)." tussen {$sender} en {$receiver} is verwijderd.");
    }
}
