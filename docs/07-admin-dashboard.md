# 07 · Admin-dashboard

Beheeromgeving op `/admin` in dezelfde kleuren als de site. **Alle admin-code staat in één map, `admin/`**
(namespace `Admin\`), zodat de site later naar een app kan zonder dat het dashboard mee hoeft te veranderen:

```
admin/
  AdminServiceProvider.php    laadt alles hieronder (staat in bootstrap/providers.php)
  routes.php                  alle admin-routes (prefix /admin, namen admin.*)
  Http/Controllers/           DashboardController, UserController, ChallengeController, FriendshipController,
                              AnnouncementController,
                              ActivityController, ActivityReportController, LogController
  Http/Requests/              UserRequest, ChallengeRequest (validatie)
  Http/Middleware/            EnsureUserIsAdmin (alias "admin")
  Console/                    MakeAdminCommand (upmove:admin)
  resources/views/            layout, dashboard, users/, challenges/, activities/, reports/, logs/, partials/
                              (in code: view('admin::users.index'), @include('admin::partials.field'))
  resources/css/admin.css     eigen Tailwind-bundel met de kleuren van de site + dark mode
  resources/js/admin.js       bevestigdialoog bij verwijderen + afbeeldingsvoorbeeld
```

Gedeeld met de site zijn alleen de **modellen** (`app/Models`, waaronder `AuditLog`) en `ChallengeService`:
dat is de database, en die hoort bij allebei. De site linkt alleen naar `route('admin.dashboard')` vanaf
de instellingenpagina.

## Indeling van het scherm

- **Laptop/desktop:** zijbalk links met de onderdelen, onderaan wie er is ingelogd, **Naar de app** (home)
  en **Uitloggen** (naar `/login`).
- **Telefoon:** bovenbalk met een home- en een uitlogknop, daaronder de onderdelen als tabs.
- **Meldingen:** openstaande activiteitsmeldingen staan op het dashboard en hebben een eigen overzicht.
- **Terug-pijltje** linksboven naast de titel: op een overzicht terug naar het dashboard, bij bewerken of
  aanmaken terug naar het overzicht. Het dashboard zelf heeft geen pijltje.
- Een pagina vult in de layout de secties `title`, `heading`, `subheading`, `back` (URL van het pijltje)
  en `actions` (knoppen rechts naast de titel).

## Toegang

- Alleen gebruikers met `users.is_admin = true`; gasten gaan naar `/login`, anderen krijgen 403.
- `is_admin` is niet mass-assignable: registreren of het profiel aanpassen kan het niet aanzetten.
- Iemand beheerder maken (of met `--remove` weer weghalen):

  ```bash
  php artisan upmove:admin sanne            # gebruikersnaam of e-mailadres
  php artisan upmove:admin sanne --remove
  ```

- Daarna kan een beheerder in het dashboard andere gebruikers beheerder maken.
- In een gebruikersformulier zijn profiel-, XP- en wachtwoordvelden bij bewerken uitgeschakeld; alleen de
  beheerdersrol is wijzigbaar. De beheerder kan een tijdelijke link aanmaken en rechtstreeks delen.
  De gebruiker kan daarmee profielgegevens en wachtwoord aanpassen; XP en beheerdersrechten zijn uitgesloten.
- Beheerders zien in **Instellingen → Beheer** een kaart "Admin dashboard".
- Je kunt je eigen beheerdersrechten niet weghalen en je eigen account hier niet verwijderen
  (dat laatste kan via Instellingen › Account).

## Routes (prefix `/admin`, namen `admin.*`, middleware `web` + `auth` + `admin`)

| Methode | URL | Naam | Actie |
|---|---|---|---|
| GET | `/admin` | `admin.dashboard` | totalen, nieuwste gebruikers, laatste logs |
| GET | `/admin/gebruikers` | `admin.users.index` | lijst + zoeken (`?q=`), 15 per pagina |
| GET/POST | `/admin/gebruikers/create`, `/admin/gebruikers` | `admin.users.create`/`store` | gebruiker aanmaken |
| GET/PUT | `/admin/gebruikers/{user}/edit`, `/admin/gebruikers/{user}` | `admin.users.edit`/`update` | gegevens alleen-lezen; beheerrechten wijzigen |
| POST | `/admin/gebruikers/{user}/resetlink` | `admin.users.profile-reset-link` | eenmalige, tijdelijk geldige profiel-resetlink maken |
| DELETE | `/admin/gebruikers/{user}` | `admin.users.destroy` | `User::deleteAccount()` (ook afbeeldingen) |
| GET | `/admin/challenges` | `admin.challenges.index` | lijst + zoeken |
| GET/POST | `/admin/challenges/create`, `/admin/challenges` | `admin.challenges.create`/`store` | toevoegen |
| GET/PUT | `/admin/challenges/{challenge}/edit`, `/admin/challenges/{challenge}` | `admin.challenges.edit`/`update` | bewerken |
| DELETE | `/admin/challenges/{challenge}` | `admin.challenges.destroy` | `ChallengeService::delete()` |
| GET | `/admin/activiteiten` | `admin.activities.index` | activiteiten van iedereen + zoeken |
| DELETE | `/admin/activiteiten/{activity}` | `admin.activities.destroy` | verwijderen (met afbeelding, likes, reacties) |
| GET | `/admin/meldingen` | `admin.reports.index` | activiteitsmeldingen bekijken, filter op status |
| PATCH | `/admin/meldingen/{report}/afwijzen` | `admin.reports.dismiss` | melding afwijzen |
| GET/POST | `/admin/mededelingen`, `/admin/mededelingen/create` | `admin.announcements.index`/`create`/`store` | mededelingen bekijken en plaatsen |
| GET/PUT/DELETE | `/admin/mededelingen/{announcement}`(`/edit`) | `admin.announcements.edit`/`update`/`destroy` | bewerken en verwijderen |
| PATCH | `/admin/mededelingen/{announcement}/aan-uit` | `admin.announcements.toggle` | snel aan- of uitzetten |
| GET | `/admin/vrienden` | `admin.friendships.index` | vriendschappen en verzoeken, filter op status (`?status=accepted` of `pending`) en zoeken (`?q=`), 20 per pagina |
| DELETE | `/admin/vrienden/{friendship}` | `admin.friendships.destroy` | vriendschap of verzoek verwijderen (gelogd) |
| GET | `/admin/logs` | `admin.logs.index` | logboek, filter op soort (`?action=`) en zoeken, 30 per pagina |

## Challenges

- Moeilijkheid: kies Beginner, Gevorderd of Expert (`Challenge::DIFFICULTIES`); andere waarden worden geweigerd.
- Afbeelding: een bestand in `public/` (bijv. `images/challenges/foto.jpg`) of een https-URL.
  Uploaden kan (nog) niet.
- Verwijderen: voltooiingen verdwijnen mee, verdiende XP blijft staan; wie de challenge open had,
  krijgt bij het volgende bezoek een nieuwe.

## Activiteitsmeldingen

- Gebruikers melden andermans activiteit vanuit de communitykaart; per gebruiker kan een activiteit één keer worden gemeld.
- Het dashboard toont het aantal openstaande meldingen en de drie nieuwste. In **Meldingen** kan een beheerder een melding afwijzen of de activiteit verwijderen.
- Verwijderen wist ook de bijbehorende meldingen, afbeelding, likes en reacties; afwijzen bewaart de melding in de afgewezen lijst.

## Grafieken (dashboard)

- **Actieve gebruikers per dag** (laatste 30 dagen): unieke gebruikers met een logregel die dag (inloggen,
  challenge voltooien, activiteit plaatsen, beheren; mislukte logins tellen niet).
- **Voltooide challenges per week** (laatste 12 weken, maandag t/m zondag): rijen in `challenge_completions`.
- `admin/resources/views/partials/bar-chart.blade.php`: staven van max. 24px, hover/focus-tooltip
  (`admin.js`), piekwaarde als label en een tabelweergave. Oranje `#ff6b4a`, in dark mode `#f5643f`.

## Mededelingen

- Tabel `announcements`: optionele titel (80), bericht (300), aan/uit en optioneel "zichtbaar tot".
- Zichtbaar op Home (`Announcement::visible()`, max. 3, nieuwste eerst) zolang hij aan staat en niet verlopen is.
- Gebruikers kunnen een mededeling wegklikken; `home.js` onthoudt dat in de browser. Na bewerken komt hij terug.
- Plaatsen, bewerken, aan/uit en verwijderen komen in het logboek.

## Logs (`audit_logs`)

Wordt bijgehouden bij: inloggen, mislukte login, uitloggen, registreren, profiel wijzigen via resetlink, eigen account verwijderen,
challenge voltooien, activiteit plaatsen en elke wijziging in het dashboard. Logregels blijven bestaan
als het account wordt verwijderd (`user_id` wordt `null`). Er worden geen wachtwoorden gelogd.

## Eén centrale database

Het dashboard leest rechtstreeks uit dezelfde MySQL-database als de site: je ziet alle gebruikers,
challenges, activiteiten en logs. Een challenge die je hier toevoegt, staat direct bij iedereen onder "Leren".
Je opent het via **Instellingen → Beheer → Admin dashboard** (alleen zichtbaar voor beheerders) of op `/admin`.
