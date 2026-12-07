<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Een melding van een gebruiker over een activiteit.
 *
 * @property int $id
 * @property int $activity_id
 * @property int $user_id
 * @property string $reason
 * @property string|null $details
 * @property string $status
 */
#[Fillable(['activity_id', 'user_id', 'reason', 'details'])]
class ActivityReport extends Model
{
    public const PENDING = 'pending';

    public const DISMISSED = 'dismissed';

    /**
     * @var array<string, string>
     */
    public const REASONS = [
        'spam' => 'Spam of reclame',
        'harassment' => 'Pesten of intimidatie',
        'inappropriate' => 'Ongepaste inhoud',
        'misleading' => 'Misleidende inhoud',
        'other' => 'Anders',
    ];

    /**
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
