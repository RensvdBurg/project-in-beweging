# UpMove iOS-app – richtlijnen voor AI-assistenten

Dit is de iOS-app van UpMove (de tegenhanger van `../android/`): een apart Laravel 13-project met **NativePHP Mobile v4**. Lees eerst
`../AGENTS.md` (die regels gelden hier ook: Nederlands, nooit committen/pushen, Pint draaien, testen met
tijdelijke accounts), `../docs/10-ios-app.md` en `../docs/09-android-app.md` (app-brug).

De code is een kopie van `../android/`. Een wijziging aan de eigen code van de app (zie hieronder)
hoort meestal in **beide** apps; houd ze gelijk, behalve waar iOS echt anders is.

## Regels

- **Geen eigen gegevens in de app.** Alles gaat via de website: de app-brug (`/api/v1/app/…`, zie
  `../docs/09-android-app.md`) en de API (`../docs/08-api.md`). Nooit databasegegevens (MySQL) in deze map.
  NativePHP maakt zelf een lege SQLite-database aan; daar komen geen gebruikersgegevens in. Geen migraties.
- **Schermen en logica horen op de site.** Een nieuw scherm of een wijziging maak je op de website; de app
  neemt het over via de sync en de brug. Pas de app alleen aan voor dingen die echt app-specifiek zijn.
- **Gesynchroniseerde paden niet aanpassen** (`resources/views`, `resources/css`, `resources/js`,
  `public/js`, `public/images`, `routes/site.php`, `app/Models`, `app/Support`, `app/Services`, `admin/`,
  `routes/admin.php`): dat is
  een kopie van de website (`scripts/sync-site.php`, draait vanzelf bij `npm run build`) en staat in
  `.gitignore`.
- Eigen code van de app: `app/Native` (brug, API, token), `app/Http`, `resources/app-views`,
  `routes/web.php`, `bootstrap/app.php`, `config/`.
- Alle verkeer met de site via `App\Native\Bridge` en `App\Native\UpMoveApi`; geen `Http::` in andere code
  (uitzondering: `SiteImageController`).
- Het API-token staat versleuteld op het toestel (`App\Native\TokenStore`).
- Iets wat alleen in de WebView misgaat (zie "Eigenaardigheden van de WebView" in
  `../docs/09-android-app.md`, en hetzelfde voor WKWebView op iOS): oplossen in `resources/app-js/webview-fixes.js` of een middleware van de
  app, niet in de gedeelde views of scripts van de site.
- De map `nativephp/` is gegenereerd (`php artisan native:install ios --force`): niet aanpassen.
