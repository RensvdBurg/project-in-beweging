# Admin-dashboard (map `admin/`)

Alles van het admin-dashboard staat in deze map: controllers, validatie, middleware, het commando
`upmove:admin`, de routes, de views, de css en de js. `AdminServiceProvider` laadt het
(geregistreerd in `bootstrap/providers.php`, autoload `Admin\` in `composer.json`, entrypoints in
`vite.config.js`).

Het dashboard gebruikt van de rest van het project alleen de modellen (`app/Models`) en
`App\Services\ChallengeService`, plus de routes `home` en `logout` van de site.

Uitleg over toegang, routes en logs: `docs/07-admin-dashboard.md`.

## Android-app

Het dashboard zit ook in de Android-app: de routes staan daarvoor ook onder `/api/v1/app/admin` (app-brug,
zie `AdminServiceProvider` en `docs/09-android-app.md`), en de app kopieert de views, CSS en JS. Een wijziging
hier komt dus vanzelf in de app bij de volgende build. Houd je aan dezelfde regels als de site: geen
databasequery's in views (gegevens via de controller, eager loaden).
