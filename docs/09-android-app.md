# 09 · Android-app (map `android/`)

> De iOS-app (map `ios/`) is een kopie van deze app en werkt hetzelfde; verschillen in `10-ios-app.md`.

De app is een **apart Laravel 13-project met NativePHP Mobile v4**. NativePHP stopt PHP en Laravel in de
APK; de app draait dus op de telefoon. De app heeft **geen eigen gegevens**: alles gaat via de website
naar MySQL op de server.

De app bevat **alle schermen van de site, precies zoals op de site**: dezelfde Blade-views, CSS en
JavaScript, dezelfde routes en routenamen. Alleen de gegevens komen via het internet.

```
project-in-beweging/          ← website + API (de "bron")
├── app/Http/Middleware/AppBridge.php   app-brug (site-kant)
└── android/                  ← de app
    ├── app/Native/                     eigen code: Bridge (app-brug), UpMoveApi, TokenStore
    ├── app/Http/                       inloggen (AuthController), BridgeController, afbeeldingen
    ├── resources/app-views/            eigen views van de app (errors.api)
    ├── routes/web.php                  laadt routes/site.php en stuurt alles naar de brug
    ├── scripts/sync-site.php           kopieert de site (zie hieronder)
    ├── config/upmove.php               adres van de API (UPMOVE_API_URL)
    └── nativephp/                      gegenereerd Android-project (niet in git)
```

## De app-brug

Elke route van de site bestaat op de site twee keer: gewoon (`/community`, sessie + cookie) en onder
`/api/v1/app` (`/api/v1/app/community`, met het API-token). Dat regelt `bootstrap/app.php` van de site
(`then:` + middlewaregroep `app-bridge`). Dezelfde controllers draaien, maar `AppBridge` maakt van het
antwoord JSON:

| Antwoord van de controller | Wordt | De app doet |
|---|---|---|
| `view('community', [...])` | naam van de view + de gegevens (geserialiseerd) + ingelogde gebruiker + meldingen | tekent dezelfde view met dezelfde gegevens |
| `redirect(...)` (met `with(...)`, `withErrors`, `withInput`) | adres + meldingen | redirect in de app, meldingen in de sessie van de app |
| JSON (fetch vanuit JavaScript) | ongewijzigd | geeft het door |
| 403/404/… | status | dezelfde foutpagina |

Zo werkt een wijziging aan een controller, een regel of de database meteen in de app, zonder nieuwe build.

In de app (`android/routes/web.php`) wijst elke route uit `routes/site.php` naar `BridgeController`
(→ `App\Native\Bridge`). Uitzonderingen: aanmelden/registreren/uitloggen (`AuthController`, via de
gewone API) en `activities.image` (`SiteImageController` haalt de afbeelding bij de site op; de
handtekening in het adres maakt de site).

Regels voor code op de site, zodat de app blijft werken:

- **Geen databasequery's in views.** Gegevens gaan via de controller (of een view composer met
  `App\Support\ViewGlobals`, die de brug ook meestuurt). Relaties die een view gebruikt: eager loaden.
- Iets wat alleen de site kan uitrekenen (zoals een ondertekend adres): zet het in
  `bridgeAttributes()` van het model (zie `Activity`).
- Gebruik `route()` en relatieve adressen; `URL::signedRoute(..., absolute: false)` met `signed:relative`.
- `Auth::logout()` alleen als de guard een `StatefulGuard` is (met een token is er geen sessie).
- Klassen die de gegevens van een view bevatten, moeten in `App\Models` staan of in de lijst
  `allowedClasses()` in `android/app/Native/Bridge.php` (beveiliging: niets anders wordt uitgepakt).

## Admin-dashboard

Het admin-dashboard (map `admin/`) zit ook in de app en werkt precies zoals de rest: `AdminServiceProvider`
registreert de admin-routes ook onder `/api/v1/app/admin` (middleware `app-bridge`, `auth`, `admin`), en
`scripts/sync-site.php` kopieert `admin/resources/{views,css,js}` naar dezelfde paden in `android/` en
`admin/routes.php` naar `android/routes/admin.php`. De app laadt die routes met prefix `admin` en namen
`admin.*` en stuurt ze door via de brug; de views heten ook in de app `admin::…`. Beheerders zien in
Instellingen dezelfde knop als op de site. Of iemand beheerder is, controleert alleen de site (anders 403).

## App-icoon

`android/public/icon.png` (1024×1024) is het app-icoon; NativePHP maakt daar bij elke build
(`native:run`) alle Android-formaten van. Het is het UpMove-logo (`public/images/logo-icon.svg` van de
site) als vol oranje vlak zonder ronde hoeken: Android geeft het icoon zelf de vorm, en zo blijft er geen
witte rand over van de (witte) achtergrondlaag. Bron: `android/resources/app-icon/icon.svg`. Aanpassen?
Wijzig de SVG en maak de PNG opnieuw (bijv. met Chrome: `chrome --headless --screenshot=public/icon.png
--window-size=1024,1024 icon.svg`).

## Pushmeldingen

De app krijgt pushmeldingen via Firebase Cloud Messaging (FCM), **alleen binnen de werk-/schooltijden**
uit de instellingen (de dagen in `workDays`, de tijden van die dag in `workSchedule`):

- **Nieuwe opdracht**: bij het begin van elk challenge-blok (elke 90 minuten).
- **Herinnering**: elke *herinneringsfrequentie* minuten na de begintijd (bijv. 08:30 + 45 = 09:15).
- Vallen beide in dezelfde minuut, dan alleen "nieuwe opdracht". Een tik op de melding opent home.

| Kant | Wat |
|---|---|
| Site | `App\Services\PushScheduleService` (wie, wanneer), `PushNotificationService` (versturen via FCM HTTP v1, ongeldige tokens opruimen), commando `upmove:push` (elke minuut via de planner), tabel `push_tokens`, `POST/DELETE /api/v1/push-token` |
| App | `App\Native\PushRegistration`: na inloggen/registreren toestemming vragen en het FCM-token naar de site sturen (event `TokenGenerated`); bij terugkeer in de app opnieuw aanmelden |

### Instellen (eenmalig)

1. **Firebase-project** (gratis) op console.firebase.google.com. Voeg een Android-app toe met de
   package-naam van de app (`NATIVEPHP_APP_ID`, bijv. `nl.upmove.app`) en download `google-services.json`
   naar `android/` (naast `composer.json`).
2. **Plugin in de app**: de gratis plugin `fatlum/nativephp-push` (MIT). Die levert alleen het
   Android-deel (Kotlin + Firebase-SDK) bij de push-API die al in NativePHP zit; onze code
   (`PushRegistration`) gebruikt die API. In `android/`:
   ```bash
   composer require fatlum/nativephp-push:^0.1.4
   php artisan vendor:publish --tag=nativephp-plugins-provider
   php artisan native:plugin:register fatlum/nativephp-push
   php artisan native:plugin:list
   php artisan native:run android
   ```
   De plugin eist `APS_ENVIRONMENT` in `android/.env` (alleen voor iOS; staat al in `.env.example`
   op `development`), anders stopt de build met "Missing required plugin secrets".
   Niet samen met de betaalde `nativephp/mobile-firebase` installeren (zelfde bridge-functies).
   `config/push.php` staat alleen het event van de plugin zelf toe (beveiliging). Zonder plugin doet
   `PushRegistration` niets en werkt de app gewoon. Zonder `google-services.json` stopt de build.
3. **Sleutel op de server**: Firebase Console → Projectinstellingen → Serviceaccounts → "Nieuwe
   privésleutel genereren". Zet het JSON-bestand buiten git (bijv. `storage/firebase/service-account.json`,
   staat in `.gitignore`) en in `.env`: `FIREBASE_CREDENTIALS=` met het volledige pad. Zonder sleutel wordt
   er niets verstuurd.
4. **Planner laten draaien**: lokaal `php artisan schedule:work` (terminal open laten); op de server een
   cronjob `* * * * * php artisan schedule:run`.

Testen: `php artisan upmove:push --test=<gebruikersnaam>` stuurt direct een testmelding naar de
toestellen van die gebruiker (met een testaccount, nooit een echt account).

## Eigenaardigheden van de WebView (NativePHP)

Een paar dingen werken in de WebView van NativePHP anders dan in een browser. De app vangt ze op, zonder
dat de site of de styling verandert:

| Probleem | Gevolg zonder oplossing | Oplossing in `android/` |
|---|---|---|
| NativePHP zet zelf een `X-CSRF-TOKEN`-header; stuurt JavaScript van de site er ook een mee, dan wordt het `token, token` | 419 bij `fetch` met eigen CSRF-header (zoals instellingen opslaan) | `app/Http/Middleware/CollapseDuplicateCsrfHeaders.php` |
| De body van een `fetch` gaat apart naar Android; NativePHP wacht daar maar 50 ms op, en vooral bij het eerste verzoek na het laden komt PHP een leeg verzoek binnen | "Je instellingen konden niet worden opgeslagen", of een like/reactie die niet lukt | `resources/app-js/webview-fixes.js` (zet `X-UpMove-Has-Body`, stuurt opnieuw bij 409) + `app/Http/Middleware/RetryMissingBody.php` |
| `fetch(..., { keepalive: true })` verliest de body | idem | `webview-fixes.js` zet keepalive uit (in de app niet nodig) |

`webview-fixes.js` komt via `AddAppScript` direct na `<head>` in elke pagina, dus vóór de scripts van de
site. Debuggen van de WebView kan met Chrome (`chrome://inspect`) zolang de app een debug-build is.

## Wijzigingen op de site → ook in de app

| Wat | Hoe |
|---|---|
| Controllers, regels, gegevens, admin | Vanzelf: de app vraagt alles via de brug aan de site. Geen nieuwe app-build nodig. |
| Views, CSS, JavaScript, afbeeldingen, routes, modellen | `scripts/sync-site.php` kopieert ze bij elke `npm run build` in `android/` (dus bij elke `native:run`). Nieuwe app-build nodig. |
| Nieuw scherm op de site | Vanzelf bij de volgende app-build (route en view worden meegekopieerd). |

De kopie staat op dezelfde paden als op de site (`resources/views`, `app/Models`, …) en in `.gitignore`
van de app: nooit daar aanpassen.

## Inloggen in de app

1. `AuthController` in de app stuurt het formulier door naar `POST /api/v1/login` (of `/register`).
2. Het token wordt versleuteld bewaard (`TokenStore`, met `Crypt`; NativePHP maakt per toestel een eigen
   `APP_KEY` die in de Android Keystore staat). De betaalde SecureStorage-plugin is niet nodig.
3. Middleware `auth` is in de app `RequireApiToken`: alleen door met een token. Geeft de site `401` (token
   verlopen of ingetrokken, bijvoorbeeld na een nieuw wachtwoord), dan wist de app het token en gaat hij
   terug naar het inlogscherm met een melding (`bootstrap/app.php`).
4. Geen verbinding? Dan het scherm `errors.api` met "Opnieuw proberen".

De app gebruikt een gewone Laravel-sessie (driver `file`) alleen voor meldingen en CSRF, niet voor
gebruikersgegevens. `auth()->user()` in de views is de gebruiker die de brug meestuurt.

## Lokaal ontwikkelen (alles op de eigen pc)

Benodigd: Android Studio met SDK (API 29+) en een emulator (AVD), JDK 17 of 21 (`JAVA_HOME`), 7-Zip,
Composer, Node.js.

**Windows Defender:** zet de projectmap en `C:\temp` in de uitzonderingen. NativePHP bouwt in `C:\temp` en
draait daar `composer install` met een vaste limiet van 5 minuten. Met de virusscanner aan duurde dat op
onze pc 4,5 minuut (en de eerste keer langer, dus "exceeded the timeout of 300 seconds"). Ook de
PHP-extensie van VS Code die `android/vendor` indexeert, maakt het trager.

De eerste build duurt lang (Gradle downloadt alles); daarna gaat het veel sneller. Bij de eerste start
pakt de app Laravel uit, wat even een zwart scherm geeft.

```bash
# Eenmalig, in android/
composer install
cp .env.example .env && php artisan key:generate
npm install
php artisan native:install android

# 1) De site (Herd) bereikbaar maken voor de emulator, in android/ (aparte terminal laten openstaan)
npm run api

# 2) App bouwen en op de emulator zetten, in android/
php artisan native:run android
```

- De emulator bereikt de pc via `10.0.2.2`, daarom staat in `android/.env`:
  `UPMOVE_API_URL=http://10.0.2.2:8000/api/v1`. Herd (`https://project-in-beweging.test`) werkt niet
  rechtstreeks vanaf de emulator: die naam en het certificaat bestaan alleen op de pc. `npm run api`
  (`scripts/dev-proxy.mjs`) zet daarom een kleine proxy op poort 8000 die alles doorstuurt naar Herd.
- **Niet `php artisan serve` gebruiken voor de app.** Die sluit na elk antwoord meteen de verbinding, en
  dan mist de emulator op Windows vaak de laatste bytes van grote antwoorden (`cURL error 18: end of
  response with … bytes missing`, of een kapotte pagina). De proxy houdt de verbinding open (keep-alive).
- **Echte telefoon** (zelfde wifi): `UPMOVE_PROXY_HOST=0.0.0.0 npm run api` en zet
  `UPMOVE_API_URL=http://<IP-adres van de pc>:8000/api/v1`. Windows vraagt dan om de firewall open te
  zetten voor Node.js (alleen privénetwerk).
- Gaat er iets mis in de app, kijk dan in het log op het toestel:
  `adb shell run-as nl.upmove.app cat app_storage/persisted_data/storage/logs/laravel.log`.
- **Snel testen in de browser** (zonder emulator, met `npm run api` aan): in `android/`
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
`UpMoveApi` http (de brug gebruikt hetzelfde adres). Android staat in een release-build ook geen onversleuteld verkeer toe.
