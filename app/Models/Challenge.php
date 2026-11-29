<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['title', 'description_extra', 'img', 'kcal_burned', 'difficulty', 'xp_reward'])]
class Challenge extends Model
{
    /**
     * Moeilijkheden waaruit je in het admin-dashboard kiest (van makkelijk naar moeilijk).
     *
     * @var list<string>
     */
    public const DIFFICULTIES = ['Beginner', 'Gevorderd', 'Expert'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kcal_burned' => 'integer',
            'xp_reward' => 'integer',
        ];
    }

    /**
     * @return HasMany<ChallengeCompletion, $this>
     */
    public function completions(): HasMany
    {
        return $this->hasMany(ChallengeCompletion::class);
    }

    /**
     * Afbeelding als volledige URL: externe URL's blijven ongewijzigd,
     * paden worden relatief aan public/ opgelost.
     */
    public function imageUrl(?int $width = null): string
    {
        if (! Str::startsWith($this->img, ['http://', 'https://', '//'])) {
            return asset($this->img);
        }

        if ($width === null) {
            return $this->img;
        }

        return self::sizedWikimediaUrl($this->img, $width);
    }

    /**
     * Wikimedia Commons-thumbnail in een kleiner formaat (bijv. 330px voor de lijst bij Leren).
     * Wikimedia levert alleen vaste breedtes; we nemen de kleinste die breed genoeg is,
     * maximaal 960px (de breedte die in de database staat, die bestaat altijd).
     */
    private static function sizedWikimediaUrl(string $url, int $width): string
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! in_array($host, ['thumb.wikimedia.org', 'upload.wikimedia.org'], true) || ! preg_match('~/\d+px-[^/]+$~', $url)) {
            return $url;
        }

        $size = 960;

        foreach ([330, 500, 960] as $step) {
            if ($width <= $step) {
                $size = $step;
                break;
            }
        }

        return (string) preg_replace('~/\d+px-([^/]+)$~', "/{$size}px-$1", $url);
    }
}
