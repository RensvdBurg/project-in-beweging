<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Mededeling van een beheerder voor bovenaan Home. Beheerd in het admin-dashboard (map admin/).
 *
 * @property string|null $title
 * @property string $message
 * @property bool $is_active
 * @property Carbon|null $ends_at
 */
#[Fillable(['title', 'message', 'is_active', 'ends_at'])]
class Announcement extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * Beheerder die de mededeling plaatste.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Nu zichtbaar op Home: aan en (als er een einddatum is) nog niet verlopen.
     *
     * @param  Builder<Announcement>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function isVisible(): bool
    {
        return $this->is_active && ($this->ends_at === null || $this->ends_at->isFuture());
    }
}
