# UpMove – richtlijnen voor AI-assistenten

Laravel 13-website met een API (`/api/v1`, zie `docs/08-api.md`) voor de Android-app in de map
`android/` (apart Laravel-project met NativePHP Mobile; eigen regels in `android/AGENTS.md`, uitleg in
`docs/09-android-app.md`) en de iOS-app in de map `ios/` (kopie daarvan; `ios/AGENTS.md`,
`docs/10-ios-app.md`). Alle UI-teksten en code-commentaar zijn in het
**Nederlands**.

Lees eerst `docs/03-architectuur.md` (routes, schema, bedrijfsregels) en `docs/04-styling.md`.

## Regels

- **Nooit `git commit` of `git push`** (ook niet stagen om te committen). Het team commit en pusht zelf;
  meld aan het eind welke bestanden je hebt gewijzigd.
- **Styling niet wijzigen** tenzij expliciet gevraagd: het design is 1-op-1 overgenomen uit de vanilla-versie.
  Gebruik de bestaande Tailwind-themakleuren (`bg-orange`, `text-muted`, …) en de dark-mode-klassen
  (`settings-card`, `settings-divider`, …) op nieuwe kaarten.
- De database is **MySQL** (lokaal: XAMPP, database `upmove`). De site draait via **Laravel Herd** op
  `https://project-in-beweging.test`. Controllers lezen en schrijven de database rechtstreeks met Eloquent;
  geen SQLite. De Android-app heeft geen eigen database en praat alleen via de API (Sanctum-tokens);
  API-controllers staan in `app/Http/Controllers/Api/`, gedeelde logica in services (zoals `AuthService`),
  JSON via `app/Http/Resources/`. Schemawijzigingen altijd via een migratie; standaarddata (zoals challenges)
  hoort in een migratie, niet (alleen) in een seeder.
- De Android-app toont dezelfde views via de app-brug (`docs/09-android-app.md`): **geen databasequery's
  in views** (gegevens via de controller, eager loaden), en ondertekende adressen relatief
  (`absolute: false`). Een nieuw scherm hoeft dan niet apart voor de app gebouwd te worden.
- Challenge-logica hoort in `app/Services/ChallengeService.php`, niet in controllers of views.
- **Admin-dashboard: alle code in de map `admin/`** (namespace `Admin\`, views als `admin::…`, eigen
  `admin/resources/css/admin.css` en `admin/resources/js/admin.js`). Zet daar geen code van de site in, en
  geen admin-code in `app/` of `resources/` (alleen de modellen en `ChallengeService` worden gedeeld).
- Geen hardgecodeerde URL's: gebruik `route()` en `asset()`; assets via `@vite`.
- Nieuwe JS-entrypoints toevoegen aan `input` in `vite.config.js`.
- Geen externe CDN's nodig maken voor kernfunctionaliteit: scripts, lettertypen en iconen/afbeeldingen van
  de site zelf blijven lokaal gebundeld. Uitzondering: de foto's van challenges zijn URL's naar Wikimedia
  Commons (`Challenge::imageUrl()` kiest het formaat). Geen Unsplash gebruiken.
- Er zijn (voorlopig) geen geautomatiseerde tests of CI. Controleer wijzigingen door de pagina's in de
  browser te openen, en draai na PHP-wijzigingen `vendor/bin/pint`.
- Test nooit met echte gegevens: maak tijdelijke testaccounts/-data aan en ruim die daarna op.
