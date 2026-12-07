<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'body', 'parent_id'])]
class ActivityComment extends Model
{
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<ActivityComment, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ActivityComment::class, 'parent_id');
    }

    /**
     * @return HasMany<ActivityComment, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(ActivityComment::class, 'parent_id');
    }

    /**
     * Gebruikers die deze reactie leuk vinden.
     *
     * @return BelongsToMany<User, $this>
     */
    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'activity_comment_likes', 'comment_id')->withTimestamps();
    }
}
