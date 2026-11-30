<?php

namespace App\Support;

use App\Models\User;

/**
 * De rondleidingen voor nieuwe gebruikers: welke hoort bij welke pagina (route).
 * De stappen zelf staan in resources/js/tours.js, onder dezelfde namen.
 */
final class Tours
{
    /** Home heeft drie tabbladen zonder nieuwe pagina, elk met een eigen rondleiding. */
    private const ROUTES = [
        'home' => ['home', 'ranglijst', 'leren'],
        'challenges.show' => ['challenge'],
        'activities.index' => ['activiteiten'],
        'activities.all' => ['alle-activiteiten'],
        'community.index' => ['community'],
        'statistics' => ['statistieken'],
        'profile.show' => ['profiel'],
        'friends.index' => ['vrienden'],
        'settings' => ['instellingen'],
        'account' => ['account'],
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_merge(...array_values(self::ROUTES));
    }

    /**
     * De rondleidingen van deze pagina die de gebruiker nog niet heeft gezien.
     *
     * @return list<string>
     */
    public static function unseen(User $user, ?string $routeName): array
    {
        return array_values(array_diff(self::ROUTES[$routeName] ?? [], $user->seen_tours ?? []));
    }
}
