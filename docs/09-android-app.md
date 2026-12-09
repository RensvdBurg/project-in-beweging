# 09 · Android-app (map `android/`)

De app is een **apart Laravel 13-project met NativePHP Mobile v4**. NativePHP stopt PHP en Laravel in de
APK; de app draait dus helemaal op de telefoon. De app heeft **geen eigen gegevens**: alles gaat via de API
van de website (`08-api.md`) naar MySQL op de server.

```
project-in-beweging/          ← website + API (de "bron")
└── android/                  ← de app
    ├── app/Services/UpMoveApi.php      alle API-aanroepen
    ├── app/Support/TokenStore.php      API-token, versleuteld op het toestel
    ├── app/Http/Controllers/           schermen (praten alleen met UpMoveApi)
    ├── resources/views/                eigen views van de app (gaan voor)
    ├── resources/site/                 KOPIE van de website (niet aanpassen, niet in git)
    ├── scripts/sync-site.php           maakt die kopie
    ├── config/upmove.php               adres van de API (UPMOVE_API_URL)
    └── nativephp/                      gegenereerd Android-project (niet in git)
```

## Wijzigingen op de site → ook in de app

| Wat | Hoe |
|---|---|
| Logica en gegevens (challenges, XP, regels, admin) | Vanzelf: de app vraagt alles aan de API, en die gebruikt dezelfde code als de site. Geen nieuwe app-build nodig. |
| Styling (Tailwind-thema, `resources/css/app.css`) | `scripts/sync-site.php` kopieert de CSS van de site bij elke `npm run build` in `android/`. |
| Gedeelde schermen (nu: aanmelden/registreren) | Dezelfde kopie: de views en scripts uit `$shared` in `scripts/sync-site.php`. De app gebruikt dezelfde routenamen (`login`, `login.store`, `register`, …), dus `route()` in die views werkt ongewijzigd. |
| Een nieuw scherm of nieuwe functie op de site | Niet vanzelf: maak een API-endpoint, zet de view in `$shared` (of maak een eigen app-view) en voeg de route in de app toe. |

Een view van de site die iets doet wat de app niet kan (bijvoorbeeld `auth()->user()` of een
database-query), werkt in de app niet. Geef zulke views hun gegevens als variabelen mee vanuit de
controller. Dan kan de app-controller dezelfde variabelen uit de API vullen.

## Inloggen in de app

1. `AuthController` in de app stuurt het formulier door naar `POST /api/v1/login` (of `/register`).
2. Het token wordt versleuteld bewaard (`TokenStore`, met `Crypt`; NativePHP maakt per toestel een eigen
   `APP_KEY` die in de Android Keystore staat). De betaalde SecureStorage-plugin is niet nodig.
3. Middleware `token` (`RequireApiToken`) laat alleen door als er een token is. Geeft de API `401` (token
   verlopen of ingetrokken, bijvoorbeeld na een nieuw wachtwoord), dan wist de app het token en gaat hij
   terug naar het inlogscherm met een melding (`bootstrap/app.php`).
4. Geen verbinding? Dan het scherm `errors.api` met "Opnieuw proberen".

De app gebruikt een gewone Laravel-sessie (driver `file`) alleen voor meldingen en CSRF, niet voor
gebruikersgegevens.

## Lokaal ontwikkelen (alles op de eigen pc)

Benodigd: Android Studio met SDK (API 29+) en een emulator (AVD), JDK 17 of 21 (`JAVA_HOME`), 7-Zip,
Composer, Node.js. Tip: zet de projectmap en `C:\temp` in de uitzonderingen van Windows Defender (snellere
builds).

```bash
# Eenmalig, in android/
composer install
cp .env.example .env && php artisan key:generate
npm install
php artisan native:install android

# 1) API starten: in de map van de WEBSITE (aparte terminal laten openstaan)
php artisan serve --port=8000

# 2) App bouwen en op de emulator zetten, in android/
php artisan native:run android
```

- De emulator bereikt de pc via `10.0.2.2`, daarom staat in `android/.env`:
  `UPMOVE_API_URL=http://10.0.2.2:8000/api/v1`. Herd (`https://project-in-beweging.test`) werkt niet vanaf
  de emulator: die naam en het certificaat bestaan alleen op de pc.
- **Echte telefoon** (zelfde wifi): start de API met `php artisan serve --host=0.0.0.0 --port=8000` en
  zet `UPMOVE_API_URL=http://<IP-adres van de pc>:8000/api/v1`. Windows vraagt dan om de firewall open te
  zetten voor PHP (alleen privénetwerk).
- **Snel testen in de browser** (zonder emulator): in `android/`
  `UPMOVE_API_URL=http://127.0.0.1:8000/api/v1 php artisan serve --port=8001` en open
  `http://127.0.0.1:8001`.
- Houd `NATIVEPHP_APP_VERSION=DEBUG` tijdens het ontwikkelen: dan pakt de app bij elke start de nieuwste
  code uit. Bij een echte versie moet `NATIVEPHP_APP_VERSION_CODE` elke build omhoog.
- Na `git pull` met wijzigingen aan de site: gewoon opnieuw `php artisan native:run android` (dat draait
  `npm run build`, en dus ook de sync).
- Op deze pc staat npm op `ignore-scripts=true`; daarom draait de sync in het `build`-script zelf en niet
  in een `prebuild`-hook.

## Later: online

Zodra de site online staat, moet `UPMOVE_API_URL` een **https**-adres zijn. In productie weigert
`UpMoveApi` http. Android staat in een release-build ook geen onversleuteld verkeer toe.
