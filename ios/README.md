# UpMove iOS-app

Laravel 13 + NativePHP Mobile v4. De app praat via de API met de website in de map erboven; zie
`../docs/10-ios-app.md` voor de uitleg (en `../docs/09-android-app.md` voor hoe de app-brug werkt) en
`../docs/08-api.md` voor de API. Alleen te bouwen op een Mac met Xcode.

## Snel starten

```bash
# Eenmalig (in ios/)
composer install
cp .env.example .env
php artisan key:generate
npm install
php artisan native:install ios

# Elke keer: eerst de site bereikbaar maken voor de simulator (aparte terminal, Herd moet draaien)
npm run api

# Dan de app op de simulator (in ios/)
php artisan native:run ios
```
