# UpMove Android-app – richtlijnen voor AI-assistenten

Dit is de Android-app van UpMove: een apart Laravel 13-project met **NativePHP Mobile v4**. Lees eerst
`../AGENTS.md` (die regels gelden hier ook: Nederlands, nooit committen/pushen, Pint draaien, testen met
tijdelijke accounts) en `../docs/09-android-app.md`.

## Regels

- **Geen eigen gegevens in de app.** Alles gaat via de API van de website (`../routes/api.php`,
  `../docs/08-api.md`). Nooit databasegegevens (MySQL) in deze map zetten. NativePHP maakt zelf een lege
  SQLite-database aan; daar komen geen gebruikersgegevens in. Geen modellen, geen migraties.
- **Alle API-verkeer via `App\Services\UpMoveApi`**, nooit `Http::` in controllers of views.
- **Logica hoort op de server**, niet in de app. Nieuwe functie? Eerst een API-endpoint in de website
  (met dezelfde service als de webcontroller), daarna het scherm in de app.
- **`resources/site/` niet aanpassen**: dat is een kopie van de website (`scripts/sync-site.php`, draait
  vanzelf bij `npm run build`). Moet een scherm van de site in de app werken? Voeg het toe aan `$shared` in
  `scripts/sync-site.php` en geef de app-routes **dezelfde routenamen** als op de site. Wijkt de app af?
  Zet een eigen view met dezelfde naam in `resources/views` (die gaat voor).
- Styling komt van de site (`resources/css/app.css` importeert de kopie). Geen eigen kleuren verzinnen.
- Het API-token staat versleuteld op het toestel (`App\Support\TokenStore`).
- De map `nativephp/` is gegenereerd (`php artisan native:install android --force`): niet aanpassen.
