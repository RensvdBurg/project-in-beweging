# UpMove Android-app

Laravel 13 + NativePHP Mobile v4. De app praat via de API met de website in de map erboven; zie
`../docs/09-android-app.md` voor de uitleg en `../docs/08-api.md` voor de API.

## Snel starten

```bash
# Eenmalig (in android/)
composer install
cp .env.example .env
php artisan key:generate
npm install
php artisan native:install android

# Elke keer: eerst de site bereikbaar maken voor de emulator (aparte terminal, Herd moet draaien)
npm run api

# Dan de app op de emulator (in android/)
php artisan native:run android
```
