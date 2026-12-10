# 10 · iOS-app (map `ios/`)

De iOS-app is de tegenhanger van de Android-app: een **apart Laravel 13-project met NativePHP Mobile v4**
in de map `ios/`, met precies dezelfde code als `android/`. Ze werkt dus ook precies hetzelfde: alle
schermen van de site via de app-brug, geen eigen gegevens, alles via de API. Lees voor de werking
`09-android-app.md` (app-brug, inloggen, sync, eigenaardigheden van de WebView); die geldt hier ook.

## Verschillen met `android/`

| | `android/` | `ios/` |
|---|---|---|
| API lokaal (`UPMOVE_API_URL`) | `http://10.0.2.2:8000/api/v1` (emulator → pc) | `http://127.0.0.1:8000/api/v1` (simulator draait op de Mac) |
| Token-naam op de site | `UpMove Android` | `UpMove iOS` |
| `platform` bij `POST /push-token` | `android` | `ios` |
| Firebase-bestand (map van de app) | `google-services.json` | `GoogleService-Info.plist` |
| Bouwen op | Windows/Mac/Linux (Android Studio) | **alleen een Mac met Xcode** |

**Houd de twee apps gelijk.** Wijzig je eigen code van de app (`app/Native`, `app/Http`,
`resources/app-views`, `resources/app-js`, `routes/web.php`, `bootstrap/app.php`, `config/`), doe dat dan
in `android/` én `ios/`, behalve de punten in de tabel. Schermen en logica horen nog steeds op de site;
die komen via de sync vanzelf in beide apps.

## Benodigd

- Een Mac met **Xcode** (gratis, App Store), één keer openen en de licentie accepteren. Daarna:
  `sudo xcode-select -s /Applications/Xcode.app/Contents/Developer`. Alleen de Command Line Tools is niet
  genoeg. Voeg in Xcode → Settings → Components een iOS-simulator toe.
- **CocoaPods** (`brew install cocoapods`): de push-plugin haalt daarmee de Firebase-SDK op.
- Composer, Node.js, Herd (de site).
- Voor een **echte iPhone, pushmeldingen, TestFlight en de App Store**: een Apple Developer-account
  (€99/jaar). Zet het Team ID in `ios/.env` (`NATIVEPHP_DEVELOPMENT_TEAM`). De simulator werkt zonder.

## Lokaal ontwikkelen

```bash
# Eenmalig, in ios/
composer install
cp .env.example .env && php artisan key:generate
npm install
php artisan native:install ios

# 1) De site (Herd) bereikbaar maken voor de simulator, in ios/ (aparte terminal laten openstaan)
npm run api

# 2) App bouwen en in de simulator zetten, in ios/
php artisan native:run ios
```

- De simulator draait op de Mac zelf, dus `127.0.0.1` is de Mac. Herd
  (`https://project-in-beweging.test`) direct gebruiken kan niet goed (het certificaat van Herd kent de
  app niet), daarom ook hier de proxy van `npm run api`.
- **Echte iPhone** (zelfde wifi): `UPMOVE_PROXY_HOST=0.0.0.0 npm run api` en zet
  `UPMOVE_API_URL=http://<IP-adres van de Mac>:8000/api/v1`. macOS vraagt dan of Node.js verbindingen mag
  ontvangen.
- **Snel testen in de browser** (zonder simulator, met `npm run api` aan): in `ios/`
  `php artisan serve --port=8002` en open `http://127.0.0.1:8002`.
- Houd `NATIVEPHP_APP_VERSION=DEBUG` tijdens het ontwikkelen. Bij een echte versie moet
  `NATIVEPHP_APP_VERSION_CODE` elke build omhoog.

## Pushmeldingen op iOS

Dezelfde plugin (`fatlum/nativephp-push`) en hetzelfde Firebase-project als Android; de site verstuurt
via FCM, en Firebase stuurt het door naar Apple (APNs). Op de site hoeft niets anders.

1. Firebase Console → hetzelfde project → **iOS-app toevoegen** met bundle-ID `nl.upmove.app`
   (`NATIVEPHP_APP_ID`). Download `GoogleService-Info.plist` en zet het in `ios/` (naast `composer.json`).
   Zonder dit bestand stopt de build.
2. Apple Developer → Certificates, Identifiers & Profiles → Keys → nieuwe sleutel met **Apple Push
   Notifications service (APNs)**. Upload het `.p8`-bestand in Firebase → Projectinstellingen → Cloud
   Messaging → Apple-app-configuratie (met Key ID en Team ID).
3. `APS_ENVIRONMENT` in `ios/.env`: `development` voor builds vanuit Xcode, `production` voor
   TestFlight en de App Store.

Pushmeldingen werken niet in de simulator met een gratis account; test ze op een echte iPhone.
