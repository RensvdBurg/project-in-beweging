# 03 · Architectuur van de Laravel-versie

> Alle gegevens staan in **MySQL** (lokaal: XAMPP, database `upmove`). De controllers hieronder lezen en
> schrijven die rechtstreeks met Eloquent; de challenge-regels staan in `ChallengeService`. Voor de
> Android-app is er een API onder `/api/v1` met Sanctum-tokens: zie `08-api.md`.

## Overzicht

```
app/
  Http/Controllers/
    AuthController.php        login, registratie, uitloggen
    ProfileResetController.php tijdelijke profiel-resetlink
    HomeController.php        home-scherm
    ChallengeController.php   volgende challenge, challenge voltooien
    ActivityController.php    eigen activiteiten toevoegen, overzicht, detailpagina, afbeelding
    CommunityController.php   feed, likes, reacties en meldingen
    SettingsController.php    instellingenpagina
    AccountController.php     profiel, wachtwoord, account verwijderen
  Models/
    User.php                  + username, full_name, birth_date, xp
    Challenge.php
    ChallengeCompletion.php
    Activity.php
    ActivityReport.php
  Services/
    ChallengeService.php      90-minutenblokken, wissellimiet, XP toekennen
bootstrap/app.php             redirects voor gast/ingelogd + CSRF-afhandeling
database/migrations/          users, challenges, challenge_completions
resources/
  css/app.css                 Tailwind 4 (1-op-1 uit src/input.css)
  js/                         app-settings, footer-nav, login, home, settings-page, account-page
  views/
    layouts/app.blade.php     gedeelde <head> (favicon, vroeger components/header.php)
    components/footer-nav.blade.php
    auth/login.blade.php
    home.blade.php
    settings/index.blade.php
    settings/account.blade.php
routes/web.php
```

De favicon van de site en het admin-dashboard gebruikt `public/images/logo-icon.svg`.

## Routes

| Methode | URL | Naam | Middleware | Actie |
|---|---|---|---|---|
| GET | `/login` | `login` | guest | `AuthController@showLogin` |
| POST | `/login` | `login.store` | guest | `AuthController@login` |
| POST | `/register` | `register` | guest | `AuthController@register` |
| GET | `/profiel-herstellen/{token}` | `profile-reset.show` | token + rate limit | profiel en wachtwoord aanpassen |
| POST | `/profiel-herstellen/{token}` | `profile-reset.update` | token + rate limit | gegevens opslaan; token eenmalig verbruiken |
| GET | `/profiel-herstellen-gereed` | `profile-reset.complete` | — | bevestiging na opslaan |
| POST | `/logout` | `logout` | auth | `AuthController@logout` |
| GET | `/` | `home` | auth | `HomeController` (`?screen=home\|ranglijst\|leren`) |
| GET | `/leren/{challenge}` | `challenges.show` | auth | `ChallengeController@show` (beschrijvingspagina) |
| POST | `/challenges/next` | `challenges.next` | auth | `ChallengeController@next` |
| POST | `/challenges/complete` | `challenges.complete` | auth | `ChallengeController@complete` |
| GET | `/activiteiten` | `activities.index` | auth | `ActivityController@index` (formulier + laatste 5) |
| POST | `/activiteiten` | `activities.store` | auth | `ActivityController@store` |
| GET | `/activiteiten/overzicht` | `activities.all` | auth | `ActivityController@all` (5 per pagina, alleen bij > 5 activiteiten) |
| GET | `/activiteiten/{activity}/afbeelding` | `activities.image` | signed | `ActivityController@image` (zonder sessie; alleen in de app gebruikt) |
| GET | `/profiel/{user}` | `profile.show` | auth | `ProfileController@show` (`?from=home\|ranglijst`, `?activity_page=n`) |
| GET | `/statistieken` | `statistics` | auth | view `statistics.index` (nog zonder gegevens, zoals in de vanilla-versie) |
| POST | `/rondleidingen` | `tours.seen` | auth | `TourController@store` (rondleiding gezien) |
| GET | `/settings` | `settings` | auth | `SettingsController@index` |
| GET | `/settings/account` | `account` | auth | `AccountController@show` |
| PUT | `/settings/account/profile` | `account.profile` | auth | `AccountController@updateProfile` |
| PUT | `/settings/account/about` | `account.about` | auth | `AccountController@updateAboutMe` ("Over mij", max. 500 tekens) |
| PUT | `/settings/account/password` | `account.password` | auth | `AccountController@updatePassword` |
| DELETE | `/settings/account` | `account.destroy` | auth | `AccountController@destroy` |

Een gast die `/` opent, gaat naar `/login`; een ingelogde gebruiker die `/login` opent, gaat naar `/`.

## Databaseschema

### `users`
| Kolom | Type | Opmerking |
|---|---|---|
| id | integer PK | |
| email | string(254), uniek | |
| username | string(30), uniek | `^[A-Za-z0-9_.-]{3,30}$` |
| password | string | bcrypt-hash (cast `hashed`) |
| full_name | string(150) | |
| about_me | string(500), standaard `''` | uit de oude MySQL-database |
| birth_date | date | |
| xp | unsigned integer, standaard 0 | totaal verdiende XP |
| is_admin | boolean, standaard false | mag het admin-dashboard openen (zie `docs/07-admin-dashboard.md`) |
| seen_tours | json, nullable | rondleidingen die al zijn gezien (zie "Rondleiding") |
| remember_token, timestamps | | Laravel-standaard |

### Profiel-resetlink

Een beheerder maakt vanuit het admin-gebruikersformulier een tijdelijke link aan. De token wordt alleen
als SHA-256-hash opgeslagen in `profile_reset_tokens`, verloopt na dezelfde ingestelde termijn als de
wachtwoord-reset (standaard 60 minuten) en kan maar één keer worden gebruikt. De link mag naam,
gebruikersnaam, e-mailadres, geboortedatum, "Over mij" en wachtwoord aanpassen; XP en beheerdersrechten
blijven buiten bereik. Een nieuwe link maakt eerder uitgegeven links ongeldig.

### `challenges`
| Kolom | Type |
|---|---|
| id | integer PK |
| title | string |
| description_extra | text, nullable (uitleg op de beschrijvingspagina; id 52–101 komen uit `bewegingsapp`). De oude kolom `description` is verwijderd (migratie `2026_11_27_090000`). |
| img | string (URL of pad onder `public/`) |
| kcal_burned | unsigned integer |
| difficulty | string: "Beginner", "Gevorderd" of "Expert" (`Challenge::DIFFICULTIES`; in het admin-dashboard een keuzelijst) |
| xp_reward | unsigned integer |

### `challenge_completions`
| Kolom | Type |
|---|---|
| id | integer PK |
| user_id | FK → users, cascade delete |
| challenge_id | FK → challenges, cascade delete |
| challenge_interval | unsigned big integer (`intdiv(timestamp, 5400)`) |
| timestamps | |
| **uniek** | (`user_id`, `challenge_id`, `challenge_interval`) |

### `activities`
| Kolom | Type |
|---|---|
| id | integer PK |
| user_id | FK → users, cascade delete |
| title | string(150) |
| description | text (max. 2000 tekens) |
| image_path | string, nullable (pad op de `local`-schijf: `activities/{userId}/{uuid}.{ext}`) |
| timestamps | |

### `activity_comments`, `activity_likes` en `activity_comment_likes`
Reacties (`activity_id`, `user_id`, optioneel `parent_id` naar een reactie, `body` max. 1000, timestamps),
likes op activiteiten (PK `activity_id` + `user_id`, timestamps) en likes op reacties (PK `comment_id` +
`user_id`, timestamps). Alle rijen verwijderen mee bij hun ouder. Replies zijn één niveau diep en
verdwijnen mee als de bovenliggende reactie wordt verwijderd.

### `activity_reports`

Elke gebruiker kan een activiteit van iemand anders eenmaal melden, met een reden en optionele toelichting
(max. 500 tekens). Meldingen hebben de status `pending` of `dismissed`; ze verdwijnen mee als de activiteit
of melder wordt verwijderd. De unieke combinatie (`activity_id`, `user_id`) voorkomt dubbele meldingen.

### `audit_logs`
Logboek voor het admin-dashboard: `user_id` (FK → users, wordt `null` als het account verdwijnt), `action`
(zie `AuditLog::ACTIONS`), `description`, `ip_address`, `created_at`. Schrijven via `AuditLog::record()`.
Zie `docs/07-admin-dashboard.md`.

### Import uit de oude MySQL-database
`php -d extension=pdo_mysql artisan upmove:import-mysql [--images=map]` kopieert gebruikers, voltooiingen,
posts (met afbeeldingen), reacties en likes uit XAMPP-database `bewegingsapp` (verbinding `bewegingsapp` in
`config/database.php`). Alleen voor lokaal gebruik; bestaande gebruikers worden overgeslagen.

## Eigen activiteiten (`ActivityController`)

- Via de knop **Activiteiten** rechtsboven op home.
- Titel en beschrijving zijn verplicht, de afbeelding is optioneel (JPG, PNG, WebP, GIF of HEIC, max. 10 MB).
- Het overzicht onder het formulier toont de **laatste 5**. Bij **meer dan 5** verschijnt de link naar
  `/activiteiten/overzicht`: alle activiteiten met afbeelding en volledige beschrijving, **5 per pagina**.
- Afbeeldingen staan in `storage/app/public/activities/{user_id}` (schijf `public`). `Activity::imageUrl()`
  geeft met `php artisan storage:link` direct `/storage/...` terug, zonder PHP-request. Zonder die link is het
  een ondertekende URL naar `activities.image`; die route draait zonder `web`-middleware (geen sessie/cookies),
  zodat elke afbeelding zo licht mogelijk is.

## Samen in beweging (`CommunityController`)

- Op home, onder de kaart "Direct de volgende opdracht starten?": de **laatste 5** activiteiten van
  **alle** gebruikers (scope `Activity::forFeed()`), als card (`<x-community-card>`): afbeelding,
  like- en reactieknop, gebruikersnaam, beschrijving en datum.
- Bij **meer dan 5** activiteiten verschijnt de link naar `/community` (`community.index`), 5 per pagina.
- `POST /activiteiten/{activity}/melden` (`activities.report`) meldt een activiteit met een reden en optionele toelichting; eigen activiteiten melden kan niet.
- `POST /activiteiten/{activity}/like` (`activities.like`) zet een like aan/uit (`activity_likes`).
- `POST /reacties/{comment}/like` (`comments.like`) zet een like op een reactie of antwoord aan/uit (`activity_comment_likes`).
- `POST /activiteiten/{activity}/reacties` (`activities.comment`) plaatst een reactie (max. 1000 tekens).
  Een optionele `parent_id` maakt er een reply op een reactie van. Replies zijn één niveau diep en verschijnen
  onder de bovenliggende reactie. De knop **Beantwoorden** opent een klein replyveld met een slide-animatie;
  er is maximaal één antwoordveld tegelijk open, ook tussen verschillende activiteitenkaarten.
  Reacties en antwoorden hebben een eigen likeknop met teller (`activity_comment_likes`) die aan- en uitgezet kan worden.
  De kaart toont standaard de twee nieuwste reacties; **Zie meer** toont de rest in een scrollbare lijst.
  De reactie- en replyvelden klappen open via `resources/js/community.js`.
- `DELETE /reacties/{comment}` (`comments.destroy`) verwijdert een reactie; alleen de schrijver (anders 403).
  Het kruisje rechts naast een reactie is alleen zichtbaar voor de schrijver.
- Alle drie sturen terug naar dezelfde pagina, bij de card (`#activiteit-{id}`).
- **Zonder herladen:** `community.js` verstuurt deze formulieren via `fetch` (`Accept: application/json`).
  De controller geeft dan `{html, error}` terug: de bijgewerkte `<x-community-card>` (422 bij een lege
  reactie), en het script vervangt de kaart op zijn plek. Mislukt de fetch, dan wordt het formulier
  gewoon verstuurd (met herladen).
- Activiteiten staan in de database: iedereen ziet dezelfde feed.
- **Afbeelding kiezen**: een gewone bestandsupload met voorbeeldweergave (`activities.js`).
- Bij het verwijderen van een account worden ook de afbeeldingen verwijderd.

## Scheldwoordenfilter (`App\Rules\NoProfanity`)

Validatieregel die tekst met scheldwoorden weigert, met de woordenlijst in `config/profanity.php`
(`words`: alleen als los woord; `fragments`: ook midden in een woord). De tekst wordt eerst gelijkgemaakt
(kleine letters, geen accenten, `sh1t` → `shit`, `kuuut` → `kut`). Staat op: titel en beschrijving van een
activiteit, reacties, "Over mij", naam en gebruikersnaam (registreren, account, profiel-resetlink). Niet
op de toelichting bij een melding (daar mag iemand juist citeren wat er mis is) en niet in het
admin-dashboard. Heeft de validator een jokerteken-melding (`'full_name.*'`), zet dan
`'full_name.'.NoProfanity::class` ervóór, anders wint het jokerteken. De app hoeft niets te doen: de
controle gebeurt op de site.

## Aanmelden en registreren (`AuthController`)

- Eén pagina (`resources/views/auth/login.blade.php`) met twee panelen; `resources/js/login.js` wisselt
  zonder herladen en regelt de knop "Wachtwoord tonen". Meldingen via `auth/partials/message.blade.php`.
- Inloggen met e-mailadres of gebruikersnaam, **zonder op hoofdletters te letten** (`LOWER()`, werkt
  ongeacht de collatie van de database). Registreren weigert ook "Sanne" als "sanne" al bestaat.
- Inlogbeveiliging (zoals vroeger `login_rate_limits`): max. 5 mislukte pogingen per account en 30 per
  IP-adres per 15 minuten, via Laravels `RateLimiter` (cache-driver `database`). Een geslaagde login zet
  de teller van dat account terug.
- De regels voor inloggen en registreren staan in `App\Services\AuthService`; de API (`Api\AuthController`)
  gebruikt dezelfde service.
- Bij een fout bij registreren blijven de ingevulde velden staan, behalve de wachtwoorden en het bezette
  of ongeldige e-mailadres/gebruikersnaam.

## Leren (`HomeController`, `ChallengeController@show`)

- Scherm `#screen-leren` op home (`resources/views/challenges/screen.blade.php`, `?screen=leren`): alle
  challenges op ID, zes per pagina met maximaal drie paginastippen en het huidige paginanummer onder de middelste stip;
  challenges komen trapsgewijs van boven in beeld. De paginastippen staan onder de lijst op een vaste plek,
  ook als de laatste pagina minder dan zes challenges bevat; bij bladeren schuift de stip vanaf de bladerichting
  naar het midden en wordt daar actief.
  Bladeren kan met de stippen, swipen of toetsenbord. Op een challengebeschrijving swip je naar rechts om terug te keren.
  Het zoekveld
  (`resources/js/learn.js`) zoekt in titel, beschrijving en moeilijkheid.
- `GET /leren/{challenge}` (`challenges.show`): beschrijvingspagina met afbeelding, moeilijkheid, kcal, XP
  en `description_extra`. Navbar-item "Leren" is daar actief.
- Op home staat onder "Voltooien" de knop **Wat is dit?** naar de beschrijving van de huidige opdracht.
- Animaties: kaarten schuiven in (`#screen-leren` in `app.css`); tussen lijst en beschrijving zit de
  slide-overgang die op de hele site wordt gebruikt (zie "Pagina-overgangen").
- Foto's van challenges komen van Wikimedia Commons; `Challenge::imageUrl($width)` laadt ze in het juiste formaat (330, 500 of 960 px breed).

## Ranglijst en profiel (`HomeController`, `ProfileController`)

- Scherm `#screen-ranglijst` op home (`resources/views/leaderboard/screen.blade.php`), geopend via de
  navbar of `?screen=ranglijst`: podium (2-1-3), top 10 en "Jouw positie" als je buiten de top 10 valt.
- Volgorde: `User::leaderboard()` — meeste XP, dan gebruikersnaam (hoofdletterongevoelig via `LOWER()`),
  dan ID.
  `User::leaderboardRank()` telt met dezelfde regels.
- De ranglijst heeft de categorieën **Algemeen** (standaard, `?category=algemeen`) en **Vrienden**
  (`?category=vrienden`). De algemene ranglijst toont de top 10 en je positie als je daarbuiten valt;
  de vriendenranglijst toont jou en al je vrienden. `resources/js/leaderboard.js` wisselt de categorie
  zonder paginaherlading en swipet alleen de ranglijstinhoud; de selectiepil schuift mee.
- Profiel `/profiel/{user}`: initialen, "Over mij", totaal XP, rang en de activiteiten van die gebruiker
  (`<x-community-card>`, 5 per pagina). De gebruikersnaam op een activiteitkaart linkt naar het profiel.
- De algemene ranglijst komt van de server en is voor iedereen gelijk.

## Vrienden (`FriendController`, `FriendService`)

- Tabel `friendships`: `user_id` stuurt een verzoek aan `friend_id`, `status` is `pending` of `accepted`
  (`accepted_at`). Eén rij per paar; verwijderen van een account verwijdert ook de vriendschappen (cascade).
- Alle regels staan in `App\Services\FriendService`: verzoek sturen (stuurde de ander jou al een verzoek,
  dan zijn jullie meteen vrienden), accepteren, weigeren/annuleren/verwijderen (één actie: de rij weg),
  `status()` (`none`, `sent`, `received`, `friends`, `self`), `friends()`, `incoming()`, `outgoing()`,
  `leaderboard()` en `search()`.
- Pagina `/vrienden` (`friends.index`, via de knop "Vrienden" bij de vriendenranglijst): zoeken op
  gebruikersnaam of naam (min. 2 tekens), binnengekomen verzoeken, je vrienden en verstuurde verzoeken.
  Een naam opent het profiel (`?from=vrienden`, terugknop gaat dan naar de vriendenpagina).
- Routes: `POST /vrienden/{user}` (verzoek), `POST /vrienden/{user}/accepteren`, `DELETE /vrienden/{user}`.
  Na de actie terug naar de vorige pagina met een melding (`friend_status`).
- De knoppen per situatie staan in `<x-friend-action>` (op de vriendenpagina en op het profiel);
  `resources/js/friends.js` vraagt bevestiging voordat je een vriend verwijdert.

## Bedrijfsregels (`ChallengeService`)

| Constante | Waarde | Betekenis |
|---|---|---|
| `INTERVAL_SECONDS` | 5400 | Een challenge-blok duurt 90 minuten |
| `DAILY_CHANGE_LIMIT` | 2 | Max. aantal keer per dag direct wisselen |

De challenge van het moment en de wissels per dag staan **per gebruiker in de database** (niet in de
sessie, zoals vroeger in `home_challenge` / `manual_challenge_changes_{userId}`): anders gaven uitloggen
en weer inloggen een nieuwe challenge en weer 2 wissels.

| Kolom (`users`) | Inhoud |
|---|---|
| `current_challenge_id`, `current_challenge_interval` | gekozen challenge en het blok waarvoor die geldt |
| `challenge_changes_date`, `challenge_changes_count` | datum (`Y-m-d`) en aantal directe wissels op die dag |

Een wissel gebeurt in een transactie (`lockForUpdate`), zodat twee snelle klikken allebei meetellen.

Sessiesleutels:

| Sleutel | Inhoud |
|---|---|
| `challenge_notice` (flash) | melding bij wisselen |
| `challenge_completion_notice` (flash) | melding bij voltooien |
| `auth_message`, `auth_message_type`, `auth_mode` (flash) | meldingen op het loginscherm |
| `status_message`, `status_type`, `password_form_open` (flash) | meldingen op de accountpagina |

Voltooien gebeurt in één databasetransactie: completion-rij invoegen (een dubbele rij geeft
"Je hebt deze opdracht al voltooid.") en daarna `users.xp` ophogen.

## Instellingen per gebruiker (`SettingsController`)

- Opgeslagen in `users.settings` (JSON); standaardwaarden en controle in `App\Support\UserSettings`
  (`User::preferences()` geeft altijd een volledige, geldige set).
- `settings-page.js` laadt ze uit `data-settings` en slaat elke wijziging op via
  `PUT /settings` (`settings.update`, JSON, 400 ms vertraging bij de schuifregelaar).
- De layout zet dark mode en werktijden uit de database op `<html>` (`class="upmove-dark"`,
  `data-dark-mode`, `data-work-hours`); `app-settings.js` geeft die voorrang boven localStorage.
- Werk/school: per dag een eigen start- en eindtijd in `workSchedule` (7 items, index = JavaScript
  `getDay()`, 0 = zondag), plus `workDays` (welke dagen meetellen). Instellingen van vóór de tijden per
  dag krijgen op elke dag `workStart`/`workEnd`. `UpMoveSettings.isActiveNow()` (in `app-settings.js`)
  kijkt naar de tijden van vandaag en ook naar een nachtdienst van gisteren (bijv. 22:00 - 06:00).
- Home: de melding "Te lang gezeten! (X min)" gebruikt de herinneringsfrequentie. Na het vinkje
  bewaart `home.js` het moment van wegklikken en toont de melding na X minuten opnieuw.

## Rondleiding voor nieuwe gebruikers (driver.js)

Een nieuwe gebruiker krijgt op elke pagina één keer een rondleiding (niet op het loginscherm en in het admin-dashboard).

- `AppSupportTours` koppelt routes aan rondleidingen; de stappen en teksten staan in `resources/js/tours.js`.
  Een stap wijst met `target` naar `data-tour="…"` in de view; staat dat element er niet, dan vervalt de stap.
- De layout laadt `tour.js` en `tour.css` alleen als er op de pagina nog een rondleiding niet is gezien.
- Klaar of weggeklikt met het kruisje/Escape: `tour.js` slaat de naam op in `users.seen_tours` (`tours.seen`).
- Home heeft er drie (`home`, `ranglijst`, `leren`); `footer-nav.js` meldt een tabwissel met `upmove:screen-changed`.
- De migratie zette bij bestaande accounts alles op gezien. Opnieuw bekijken (testen): zet `seen_tours` op `NULL`.
- Nieuwe pagina? Voeg de naam toe in `Tours` en `tours.js` en zet `data-tour` in de view. Let op: bestaande
  gebruikers zien die nieuwe rondleiding dan ook, tenzij een migratie hem bij hen op gezien zet.

## Client-side

| Bestand | Doel | localStorage-sleutels |
|---|---|---|
| `app-settings.js` | dark mode toepassen, `window.UpMoveSettings` | `upmove:dark-mode`, `upmove:work-hours` (reserve; server gaat voor) |
| `settings-page.js` | instellingenpagina, opslaan via `settings.update` | `upmove:settings:{userId}` (reserve) |
| `home.js` | melding wegklikken + aftelklok | `project-in-beweging:alert-dismissed-at:{userId}` |
| `leaderboard.js` | categorieën wisselen met een swipe-overgang | – |
| `community.js` | reactiepaneel open/dicht | – |
| `footer-nav.js` | schermwissel zonder herladen | – |
| `login.js` | login ↔ registratie | – |
| `account-page.js` | verwijderdialoog, wachtwoordcontrole | – |
| `activities.js` | afbeelding kiezen (bestandsupload + voorbeeld) | – |
| `page-transitions.js` | slide-overgang tussen pagina's (richting vooruit/terug) | sessionStorage `upmove:page-transition` |

`app-settings.js` en `page-transitions.js` (allebei in `public/js/`) worden in de `<head>` geladen (niet als
module), zodat ze werken vóórdat de pagina wordt getekend.

## Pagina-overgangen

Elke pagina van de site (niet het admin-dashboard) schuift in met een slide-overgang:
`resources/css/page-transition.css` (cross-document view transitions, 480 ms) en `public/js/page-transitions.js`.
Browsers zonder ondersteuning wisselen gewoon direct van pagina.

- **Vooruit** (nieuwe pagina van rechts): een klik op een gewone link naar een andere pagina.
- **Terug** (nieuwe pagina van links): links met `data-transition="back"` (alle terug-pijltjes),
  `rel="prev"` (Vorige), een tab links van de huidige in de onderste navigatie, en de terugknop van de browser.
- **Geen overgang**: formulieren (like, reactie, opslaan, challenge voltooien), herladen, links naar een
  `#anker` op dezelfde pagina, tabwissels op home zonder nieuwe pagina, en links met `data-transition="none"`.
- **Tabs op home** (Home, Ranglijst, Leren wisselen zonder nieuwe pagina): `footer-nav.js` gebruikt dezelfde
  overgang via `document.startViewTransition()`; naar een tab rechts = vooruit, links = terug.
- De **navigatiebalk** (`view-transition-name: upmove-footer`) schuift niet mee; hij vervaagt alleen naar
  of van een pagina zonder balk.
- Nieuwe terug-knop? Zet er `data-transition="back"` op.

## Navigatiebalk (`components/footer-nav.blade.php`)

Zwevende balk van glas (`.upmove-glass-nav` in `app.css`): blur, glanzende rand, alleen iconen (de naam staat
in `aria-label` en als `sr-only`-tekst). Een glazen pil (`.upmove-glass-indicator`) staat achter het actieve
icoon; de positie is de CSS-variabele `--active-index` (0 = Home … 4 = Instellingen). Bij een tabwissel op
home schuift de pil direct mee; naar een andere pagina onthoudt `footer-nav.js` de oude positie even
(sessionStorage `upmove:nav-index`) zodat de pil op de nieuwe pagina van de oude naar de nieuwe tab schuift.
