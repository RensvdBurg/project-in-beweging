<?php

namespace App\Support;

use App\Models\User;
use App\Services\FriendService;

/**
 * Gegevens die gedeelde views (zoals de navigatiebalk) nodig hebben, buiten de gegevens van
 * de controller om. Op de site via een view composer (AppServiceProvider); in de app komen ze
 * mee met elk antwoord van de app-brug, omdat de app zelf geen database heeft.
 */
class ViewGlobals
{
    /**
     * @return array{friendRequestBadge: int}
     */
    public static function for(?User $user): array
    {
        return [
            // Openstaande vriendschapsverzoeken: rood bolletje op het bekericoon (Ranglijst).
            'friendRequestBadge' => $user === null ? 0 : app(FriendService::class)->incomingCount($user),
        ];
    }
}
