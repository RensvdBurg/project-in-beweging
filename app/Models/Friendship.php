<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Vriendschap tussen twee gebruikers. user_id heeft het verzoek gestuurd, friend_id ontvangen.
 * Regels (verzoek, accepteren, verwijderen) staan in App\Services\FriendService.
 *
 * @property int $user_id
 * @property int $friend_id
 * @property string $status
 * @property Carbon|null $accepted_at
 */
#[Fillable(['user_id', 'friend_id', 'status', 'accepted_at'])]
class Friendship extends Model
{
    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'friend_id' => 'integer',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * Wie het verzoek stuurde.
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Wie het verzoek ontving.
     *
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'friend_id');
    }
}
