<?php

namespace App\Models;

use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $description
 * @property string|null $image_path
 * @property bool $reported_by_viewer
 */
#[Fillable(['title', 'description', 'image_path'])]
class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use HasFactory;

    /**
     * Afbeeldingen staan op de "public"-schijf (storage/app/public) en worden
     * via een eigen route geserveerd, zodat het ook zonder `storage:link`
     * werkt.
     */
    public const IMAGE_DISK = 'public';

    /** Activiteiten per pagina (community, eigen overzicht); ook gebruikt in de views. */
    public const PER_PAGE = 5;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ActivityComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(ActivityComment::class);
    }

    /**
     * @return HasMany<ActivityReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(ActivityReport::class);
    }

    /**
     * Gebruikers die deze activiteit leuk vinden (tabel `activity_likes`).
     *
     * @return BelongsToMany<User, $this>
     */
    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'activity_likes')->withTimestamps();
    }

    /**
     * Community-overzicht: activiteiten van iedereen, nieuwste eerst, met de
     * maker, de reacties, het aantal likes/reacties en of de kijker zelf al liket.
     *
     * @param  Builder<Activity>  $query
     */
    #[Scope]
    protected function forFeed(Builder $query, User $viewer): void
    {
        $query->with([
            'user:id,username,full_name',
            'comments' => fn ($q) => $q->whereNull('parent_id')
                ->latest()
                ->latest('id')
                ->with([
                    'user:id,username,full_name',
                    'replies' => fn ($q) => $q->latest()
                        ->latest('id')
                        ->with('user:id,username,full_name')
                        ->withCount('likes')
                        ->withExists(['likes as liked_by_viewer' => fn ($likeQuery) => $likeQuery->where('users.id', $viewer->id)]),
                ])
                ->withCount('likes')
                ->withExists(['likes as liked_by_viewer' => fn ($likeQuery) => $likeQuery->where('users.id', $viewer->id)]),
        ])
            ->withCount(['likes', 'comments'])
            ->withExists(['reports as reported_by_viewer' => fn ($q) => $q->where('user_id', $viewer->id)])
            ->withExists(['likes as liked_by_viewer' => fn ($q) => $q->where('users.id', $viewer->id)])
            ->latest()
            ->latest('id');
    }

    public function imageUrl(): ?string
    {
        // In de Android-app: vooraf uitgerekend door de site (zie bridgeAttributes()).
        if (array_key_exists('bridge_image_url', $this->attributes)) {
            return $this->attributes['bridge_image_url'];
        }

        if ($this->image_path === null) {
            return null;
        }

        // Met `php artisan storage:link`: direct het statische bestand, zonder PHP-request.
        // Zonder die link via de ondertekende route (ActivityController::image).
        if (is_dir(public_path('storage'))) {
            return asset('storage/'.$this->image_path);
        }

        // Relatief ondertekend: hetzelfde adres werkt op de site en in de app (die de
        // afbeelding dan via de site ophaalt).
        return URL::signedRoute('activities.image', $this, absolute: false);
    }

    /**
     * App-brug (App\Http\Middleware\AppBridge): waarden die alleen de site kan uitrekenen.
     *
     * @return array<string, mixed>
     */
    public function bridgeAttributes(): array
    {
        return ['bridge_image_url' => $this->imageUrl()];
    }

    protected static function booted(): void
    {
        static::deleted(function (Activity $activity): void {
            if ($activity->image_path !== null) {
                Storage::disk(self::IMAGE_DISK)->delete($activity->image_path);
            }
        });
    }
}
