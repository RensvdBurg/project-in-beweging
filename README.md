# UpMove (project-in-beweging)

Jongeren die leren voor een zittend beroep, zoals programmeren, lopen risico op gezondheidsproblemen door
langdurig zitten. UpMove stimuleert gezonde gewoontes door leerdoelen te combineren met korte beweegpauzes.

Gebouwd met **Laravel 13**, **Tailwind CSS 4** en **NativePHP Mobile 4** (iOS + Android). Alle gegevens staan
in **MySQL** op de server; de app haalt ze via de API (`docs/08-api.md`).

## Installeren

1. Start MySQL (XAMPP Control Panel) en maak een lege database `upmove` aan
   (`utf8mb4_unicode_ci`, bijv. in phpMyAdmin). Voor de tests ook `upmove_testing`.
2. Zorg dat PHP `pdo_mysql` laadt: haal in je `php.ini` de `;` weg voor `extension=pdo_mysql`.
3. Daarna:

```bash
composer install
npm install
cp .env.example .env           # DB_CONNECTION=mysql, DB_DATABASE=upmove
php artisan key:generate
php artisan migrate --seed     # tabellen + challenges + testaccount
php artisan upmove:admin test  # optioneel: testaccount beheerder maken (/admin)
```

Testaccount: gebruikersnaam `test` (of `test@example.com`), wachtwoord `password`.

## Ontwikkelen in de browser (XAMPP + Laravel Herd)

De pagina's halen hun gegevens bij de API (`/api/v1`); Herd draait de app en de API samen.

Eenmalig:

1. XAMPP Control Panel → **Config** → vink bij *Autostart of modules* alleen **MySQL** aan.
   Apache van XAMPP is niet nodig en moet uit blijven: anders vangt die `https://` af.
2. Laat Herd de projectmap serveren (Herd → Sites, of `herd link project-in-beweging` in de map) en zet
   HTTPS uit, want PHP vertrouwt het certificaat van Herd niet bij de API-aanroepen:

   ```bash
   herd unsecure project-in-beweging
   ```
3. In `.env` (staat zo al in `.env.example`):

   ```
   APP_URL=http://project-in-beweging.test
   UPMOVE_API_URL=http://project-in-beweging.test/api/v1
   ```

Daarna elke keer: XAMPP openen (MySQL start vanzelf), Herd openen, en tijdens het coderen

```bash
npm run dev                    # Vite + Tailwind met hot reload
```

Open **http://**project-in-beweging.test (met `http://`; springt de browser naar `https://`, gebruik dan een
incognitovenster of verwijder de oude omleiding via `chrome://net-internals/#hsts`).
Het admin-dashboard staat op `/admin`.

### Zonder Herd

`php artisan serve` verwerkt maar één verzoek tegelijk, dus start de API en de app als twee servers
(zet in `.env`: `UPMOVE_API_URL=http://127.0.0.1:8124/api/v1` en `APP_URL=http://localhost:8000`):

```bash
php artisan serve --port=8124  # API (+ admin-dashboard)
php artisan serve              # de app: http://127.0.0.1:8000
npm run dev
```

### Bekende problemen

- **"Geen verbinding met de server"** bij inloggen: de API is niet bereikbaar. Controleer `UPMOVE_API_URL`
  in `.env` en draai daarna `php artisan config:clear`.
- **"Not Found … Apache … Port 443"**: de browser gebruikt `https://` en Apache van XAMPP antwoordt. Stop
  Apache in XAMPP en gebruik `http://`.
- **500-fout / "Kan geen verbinding maken … Port: 3306"**: MySQL draait niet; start het in XAMPP.
- **"No application encryption key"**: `php artisan key:generate`.
- **"Target class [view] does not exist"** of **"Class … not found"**: `composer install` (na een `git pull`).

Na elke `git pull`: `composer install`, `npm install` en `php artisan migrate`.

## Draaien als mobiele app

```bash
php artisan native:install     # eenmalig, kies android/ios
npm run build
php artisan native:run
```

## Testen

```bash
php artisan test               # gebruikt de MySQL-database upmove_testing (zie phpunit.xml)
```

## Iconen

Wil je een icoon gebruiken, gebruik dan `<i class="iconoir-naam"></i>` (te vinden op https://iconoir.com/).

# github push

voordat je begint doe je:

git switch develop
git pull origin develop
git switch -c feature/NaamVanFeature

dan als je klaar bent doe je git add .
git commit -m "korte naam die uitlegt wat je gedaan hebt"
git push -u origin feature/NaamVanFeature

daarna kan je op github een pull request aanmaken *base: develop* <- compare(je eigen branch)* van develop naar test daar ga je testen werkt dat merge je hem door naar release. eind van elke week word release naar main gemerged.
dan kan iemand de code revieuwen testen en mergen

# github error

als je dit krijgt tijdens het pushen: remote: Invalid username or token. Password authentication is not supported for Git operations. fatal: Authentication failed for '
RensvdBurg/project-in-beweging.git'

doe dan
git credential-manager github login --force
en log in via de browser

# github test

git switch test
git pull origin test
git switch -c fix/NaamVanFix

voor de rest is het hetzelfe als een normale push

# github merge

als je merged maak je ook een pull request aan. Nadat iemand dan je pr heeft gecontroleerd kan hij worden gemerged. we werken op develop. En testen op test. het gaat dus
Develop -> test -> release -> main
als je van develop iets naar test merged moet je er ook voor zorgen dat het op develop komt zodat die up to date blijft.
dit doe je door voor je merged te zorgen dat je base op develop staat en als je dan iets wilt testen merge je develop weer naar test.

# logica lars

develop -> git pull origin -> git switch -c feat/naam feature -> pull request aanmaken naar develop dan merge je dat -> merge het naar een test branch source test maak je daar een branch op aan is dat goed gegaan -> merge je het naar test branch -> merge je het naar release.

eind week merge je naar main
