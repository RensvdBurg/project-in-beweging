<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BridgeController;
use App\Http\Controllers\SiteImageController;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

/*
| Alle schermen van de app = alle routes van de website (routes/site.php is een kopie van
| ../routes/web.php, zie scripts/sync-site.php). Zo bestaan dezelfde adressen en routenamen,
| en werken route('…') en de links in de gedeelde views precies als op de site.
|
| Elke route gaat naar BridgeController: die stuurt het verzoek met het token door naar de
| app-brug van de site (/api/v1/app/…) en tekent het antwoord met dezelfde Blade-view.
| Uitzonderingen: inloggen/registreren/uitloggen (eigen controller, praat met de API) en
| afbeeldingen van activiteiten (die haalt de app zelf bij de site op).
*/

// Controllers van de site bestaan niet in de app: laat ze naar de brug wijzen, zodat
// routes/site.php geladen kan worden (Laravel controleert invokable controllers meteen).
spl_autoload_register(function (string $class): void {
    $siteController = str_starts_with($class, 'App\\Http\\Controllers\\') || str_starts_with($class, 'Admin\\Http\\Controllers\\');

    if ($siteController && ! class_exists($class, false)) {
        class_alias(BridgeController::class, $class);
    }
});

// Alleen de routes uit site.php ombuigen, niet die van NativePHP of Laravel zelf.
$before = array_map(spl_object_id(...), Route::getRoutes()->getRoutes());

require __DIR__.'/site.php';

// Admin-dashboard (routes/admin.php is een kopie van ../admin/routes.php), met dezelfde prefix en
// namen als op de site. Of iemand beheerder is, controleert de site (anders 403).
Route::middleware(['web', 'auth'])->prefix('admin')->name('admin.')->group(__DIR__.'/admin.php');

$native = [
    'login' => [AuthController::class, 'showLogin'],
    'login.store' => [AuthController::class, 'login'],
    'register' => [AuthController::class, 'register'],
    'logout' => [AuthController::class, 'logout'],
    'activities.image' => [SiteImageController::class, '__invoke'],
];

/** @var RouteDefinition $route */
foreach (Route::getRoutes()->getRoutes() as $route) {
    if (in_array(spl_object_id($route), $before, true)) {
        continue;
    }

    [$controller, $method] = $native[$route->getName()] ?? [BridgeController::class, '__invoke'];

    $route->uses($controller.'@'.$method);
}

// Route::getRoutes() houdt de acties ook in een opzoeklijst bij: opnieuw opbouwen.
Route::getRoutes()->refreshActionLookups();
