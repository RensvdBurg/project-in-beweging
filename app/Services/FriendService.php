<?php

namespace App\Services;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Vrienden: verzoeken sturen, accepteren, weigeren/annuleren en verwijderen.
 * Er is hoogstens één rij per paar gebruikers (in één van beide richtingen).
 */
class FriendService
{
    /** Geen relatie. */
    public const NONE = 'none';

    /** Jij hebt een verzoek gestuurd dat nog openstaat. */
    public const SENT = 'sent';

    /** De ander heeft jou een verzoek gestuurd. */
    public const RECEIVED = 'received';

    /** Jullie zijn vrienden. */
    public const FRIENDS = 'friends';

    /** Het is je eigen profiel. */
    public const SELF = 'self';

    /**
     * Relatie van $me met $other: een van de constanten hierboven.
     */
    public function status(User $me, User $other): string
    {
        if ($me->is($other)) {
            return self::SELF;
        }

        $friendship = $this->between($me, $other);

        return match (true) {
            $friendship === null => self::NONE,
            $friendship->status === Friendship::ACCEPTED => self::FRIENDS,
            $friendship->user_id === $me->id => self::SENT,
            default => self::RECEIVED,
        };
    }

    /**
     * Verzoek sturen. Had de ander jou al een verzoek gestuurd, dan zijn jullie meteen vrienden.
     * Geeft de melding voor de gebruiker terug.
     */
    public function request(User $me, User $other): string
    {
        if ($me->is($other)) {
            return 'Je kunt jezelf niet als vriend toevoegen.';
        }

        return DB::transaction(function () use ($me, $other): string {
            $friendship = $this->between($me, $other, lock: true);

            if ($friendship === null) {
                Friendship::query()->create(['user_id' => $me->id, 'friend_id' => $other->id, 'status' => Friendship::PENDING]);

                return "Vriendschapsverzoek verstuurd naar {$other->username}.";
            }

            if ($friendship->status === Friendship::ACCEPTED) {
                return "Je bent al vrienden met {$other->username}.";
            }

            if ($friendship->user_id === $me->id) {
                return "Je hebt {$other->username} al een verzoek gestuurd.";
            }

            $this->markAccepted($friendship);

            return "Je bent nu vrienden met {$other->username}.";
        });
    }

    /**
     * Een binnengekomen verzoek van $other accepteren.
     */
    public function accept(User $me, User $other): string
    {
        return DB::transaction(function () use ($me, $other): string {
            $friendship = $this->between($me, $other, lock: true);

            if ($friendship === null || $friendship->status !== Friendship::PENDING || $friendship->friend_id !== $me->id) {
                return "Er is geen openstaand verzoek van {$other->username}.";
            }

            $this->markAccepted($friendship);

            return "Je bent nu vrienden met {$other->username}.";
        });
    }

    /**
     * Vriend verwijderen, verzoek weigeren of eigen verzoek annuleren (verwijdert de rij).
     */
    public function remove(User $me, User $other): string
    {
        $friendship = $this->between($me, $other);

        if ($friendship === null) {
            return "Je bent geen vrienden met {$other->username}.";
        }

        $message = match (true) {
            $friendship->status === Friendship::ACCEPTED => "{$other->username} is verwijderd uit je vrienden.",
            $friendship->user_id === $me->id => "Je verzoek aan {$other->username} is geannuleerd.",
            default => "Het verzoek van {$other->username} is geweigerd.",
        };

        $friendship->delete();

        return $message;
    }

    /**
     * IDs van alle vrienden van $me.
     *
     * @return list<int>
     */
    public function friendIds(User $me): array
    {
        return Friendship::query()
            ->where('status', Friendship::ACCEPTED)
            ->where(fn ($query) => $query->where('user_id', $me->id)->orWhere('friend_id', $me->id))
            ->get(['user_id', 'friend_id'])
            ->map(fn (Friendship $friendship): int => $friendship->user_id === $me->id ? $friendship->friend_id : $friendship->user_id)
            ->values()
            ->all();
    }

    /**
     * Vrienden van $me, op naam.
     *
     * @return Collection<int, User>
     */
    public function friends(User $me): Collection
    {
        return User::query()->whereKey($this->friendIds($me))->orderBy('full_name')->get();
    }

    /**
     * Vriendenranglijst: $me en alle vrienden, in dezelfde volgorde als de gewone ranglijst.
     *
     * @return Collection<int, User>
     */
    public function leaderboard(User $me): Collection
    {
        return User::query()->whereKey([...$this->friendIds($me), $me->id])->leaderboard()->get();
    }

    /**
     * Gebruikers die $me een verzoek hebben gestuurd (nieuwste eerst).
     *
     * @return Collection<int, User>
     */
    public function incoming(User $me): Collection
    {
        return User::query()
            ->whereIn('id', Friendship::query()->where('friend_id', $me->id)->where('status', Friendship::PENDING)->select('user_id'))
            ->orderBy('full_name')
            ->get();
    }

    /**
     * Gebruikers aan wie $me een verzoek heeft gestuurd dat nog openstaat.
     *
     * @return Collection<int, User>
     */
    public function outgoing(User $me): Collection
    {
        return User::query()
            ->whereIn('id', Friendship::query()->where('user_id', $me->id)->where('status', Friendship::PENDING)->select('friend_id'))
            ->orderBy('full_name')
            ->get();
    }

    public function incomingCount(User $me): int
    {
        return Friendship::query()->where('friend_id', $me->id)->where('status', Friendship::PENDING)->count();
    }

    /**
     * Gebruikers zoeken op gebruikersnaam of naam (zonder jezelf), maximaal $limit.
     *
     * @return Collection<int, User>
     */
    public function search(User $me, string $term, int $limit = 10): Collection
    {
        $like = '%'.mb_strtolower($term).'%';

        return User::query()
            ->whereKeyNot($me->id)
            ->where(fn ($query) => $query
                ->whereRaw('LOWER(username) LIKE ?', [$like])
                ->orWhereRaw('LOWER(full_name) LIKE ?', [$like]))
            ->orderBy('username')
            ->limit($limit)
            ->get();
    }

    /**
     * Status per gebruiker (id => status) voor een lijst, in één query.
     *
     * @param  iterable<User>  $users
     * @return array<int, string>
     */
    public function statuses(User $me, iterable $users): array
    {
        $ids = collect($users)->pluck('id')->all();
        $statuses = array_fill_keys($ids, self::NONE);

        Friendship::query()
            ->where(fn ($query) => $query
                ->where(fn ($q) => $q->where('user_id', $me->id)->whereIn('friend_id', $ids))
                ->orWhere(fn ($q) => $q->where('friend_id', $me->id)->whereIn('user_id', $ids)))
            ->get()
            ->each(function (Friendship $friendship) use ($me, &$statuses): void {
                $otherId = $friendship->user_id === $me->id ? $friendship->friend_id : $friendship->user_id;
                $statuses[$otherId] = match (true) {
                    $friendship->status === Friendship::ACCEPTED => self::FRIENDS,
                    $friendship->user_id === $me->id => self::SENT,
                    default => self::RECEIVED,
                };
            });

        return $statuses;
    }

    private function between(User $a, User $b, bool $lock = false): ?Friendship
    {
        return Friendship::query()
            ->where(fn ($query) => $query
                ->where(fn ($q) => $q->where('user_id', $a->id)->where('friend_id', $b->id))
                ->orWhere(fn ($q) => $q->where('user_id', $b->id)->where('friend_id', $a->id)))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
    }

    private function markAccepted(Friendship $friendship): void
    {
        $friendship->forceFill(['status' => Friendship::ACCEPTED, 'accepted_at' => now()])->save();
    }
}
