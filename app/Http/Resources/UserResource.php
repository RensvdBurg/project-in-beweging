<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * De ingelogde gebruiker zoals de API hem teruggeeft. Alleen deze velden gaan naar buiten
 * (nooit wachtwoord, tokens of beheerdersrechten).
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'full_name' => $this->full_name,
            'initials' => $this->initials(),
            'email' => $this->email,
            'about_me' => $this->about_me,
            'birth_date' => $this->birth_date?->toDateString(),
            'xp' => $this->xp,
            'rank' => $this->leaderboardRank(),
        ];
    }
}
