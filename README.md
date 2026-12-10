# UpMove (project-in-beweging)

Jongeren die leren voor een zittend beroep, zoals programmeren, lopen risico op gezondheidsproblemen door
langdurig zitten. UpMove stimuleert gezonde gewoontes door leerdoelen te combineren met korte beweegpauzes.

Gebouwd met **Laravel 13** en **Tailwind CSS 4**. Alle gegevens staan in **MySQL** (XAMPP) en de pagina's
lezen en schrijven die rechtstreeks. De Android-app staat in de map `android/` en de iOS-app in `ios/`; ze tonen dezelfde schermen en praten via de
API onder `/api/v1`; zie `docs/08-api.md`, `docs/09-android-app.md` en `docs/10-ios-app.md`.

## Nodig

- **XAMPP** (alleen voor MySQL)
- **Laravel Herd** (PHP + webserver)
- **Composer** en **Node.js/npm**

## Installeren (eenmalig)

1. XAMPP Control Panel → **Config** → vink bij *Autostart of modules* alleen **MySQL** aan en start MySQL.
   Laat **Apache uit**: Herd is de webserver, en Apache van XAMPP gebruikt anders poort 443 (HTTPS).
2. Maak in phpMyAdmin een lege database **`upmove`** aan (collatie `utf8mb4_unicode_ci`).
3. Voeg de projectmap toe in Herd (Sites → *Link an existing app*, of `herd link project-in-beweging` in de
   map) met **HTTPS aan** (of achteraf: `herd secure project-in-beweging`).
4. In de projectmap:

```bash
composer install
npm install
cp .env.example .env           # MySQL-database upmove, gebruiker root zonder wachtwoord
php artisan key:generate
php artisan migrate --seed     # tabellen + 50 challenges + testaccount
php artisan upmove:admin test  # optioneel: testaccount beheerder maken (admin-dashboard)
npm run build                  # css/js bouwen, zodat de site ook zonder `npm run dev` werkt
```

Heeft jouw MySQL een ander wachtwoord, pas dan `DB_USERNAME`/`DB_PASSWORD` aan in `.env`.

Testaccount: gebruikersnaam `test` (of `test@example.com`), wachtwoord `password`.

## Elke dag

1. Open XAMPP (MySQL start vanzelf) en Herd.
2. Open **https://project-in-beweging.test** en log in.
3. Tijdens het coderen: `npm run dev` (Vite + Tailwind met hot reload; gebruikt automatisch het
   HTTPS-certificaat van Herd).

Het admin-dashboard open je via **Instellingen → Beheer → Admin dashboard** (alleen zichtbaar voor beheerders)
of direct op `/admin`.

Na elke `git pull`: `composer install`, `npm install` en `php artisan migrate`.

### Bekende problemen

- **"Not Found … Apache … Port 443"**: Apache van XAMPP draait en antwoordt in plaats van Herd. Stop Apache
  in XAMPP (en zet het uit bij Autostart).
- **"Je verbinding is niet privé"** / certificaatfout: HTTPS staat niet aan in Herd voor deze site. Zet het
  aan in Herd (Sites) of met `herd secure project-in-beweging`.
- **Geen opmaak terwijl `npm run dev` draait**: stop `npm run dev` en start het opnieuw (na het aanzetten
  van HTTPS of het wijzigen van `APP_URL`).
- **500-fout / "Kan geen verbinding maken … Port: 3306"**: MySQL draait niet; start het in XAMPP.
- **"No application encryption key"**: `php artisan key:generate`.
- **"Target class [view] does not exist"** of **"Class … not found"**: `composer install` (na een `git pull`).
- **"Vite manifest not found"** of geen opmaak: `npm run build` (of laat `npm run dev` draaien).

Na wijzigingen aan PHP-code: `vendor/bin/pint` (code netjes opmaken).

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
