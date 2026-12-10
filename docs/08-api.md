# 08 · API voor de Android-app

De Android-app (map `android/`, Laravel + NativePHP Mobile) heeft **geen eigen database** en kent geen
databasegegevens: die zouden in de APK te vinden zijn. De app praat via deze API met de website, en de
website leest en schrijft MySQL zoals altijd. Logica die op de site verandert (bijvoorbeeld in
`ChallengeService`), geldt daardoor meteen ook in de app.

## Opbouw

| Onderdeel | Bestand |
|---|---|
| Routes (prefix `/api/v1`) | `routes/api.php`, geregistreerd in `bootstrap/app.php` |
| Controllers | `app/Http/Controllers/Api/` |
| JSON-vorm van gegevens | `app/Http/Resources/` (alleen velden die naar buiten mogen) |
| Inlog- en registratieregels | `app/Services/AuthService.php` (gedeeld met de website) |
| Tokens | Laravel Sanctum, tabel `personal_access_tokens`, `config/sanctum.php` |
| Rate limits | `app/Providers/AppServiceProvider.php` (`api`, `api-guest`) |

Regels voor nieuwe endpoints:

- Geen logica in API-controllers die ook op de site bestaat: zet die in een service (of het model) en
  gebruik hem vanuit beide controllers.
- Geef modellen altijd terug via een `JsonResource`, nooit rechtstreeks (`$user->toArray()` lekt velden).
- Teksten in foutmeldingen zijn dezelfde Nederlandse meldingen als op de site.
- Een breaking change aan een bestaand endpoint? Dan een nieuwe versie (`/api/v2`): oude app-versies
  blijven op telefoons staan.

## Inloggen met een token

1. De app stuurt `POST /api/v1/login` en krijgt een `token`.
2. De app bewaart het token veilig (NativePHP `SecureStorage`) en stuurt het mee bij elk verzoek:
   `Authorization: Bearer <token>`.
3. `POST /api/v1/logout` trekt alleen het token van dat toestel in.

- Een token verloopt na **90 dagen** (`SANCTUM_EXPIRATION` in minuten). Verlopen tokens worden dagelijks
  opgeruimd (`sanctum:prune-expired` in `routes/console.php`; daarvoor moet de scheduler draaien).
- Bij een **nieuw wachtwoord** (site, resetlink of admin) en bij het **verwijderen** van een account
  worden alle tokens van die gebruiker ingetrokken (`User::booted()`).
- De API accepteert **alleen tokens**, nooit de sessiecookie van de website (`'guard' => []` in
  `config/sanctum.php`). Daardoor is er geen CSRF-token nodig en geen CSRF-risico.
- Antwoorden zijn altijd JSON, ook bij 401/404/429 (`shouldRenderJsonWhen` in `bootstrap/app.php`).

## Endpoints

| Methode | URL | Auth | Invoer | Antwoord |
|---|---|---|---|---|
| POST | `/api/v1/login` | – | `login` (e-mail of gebruikersnaam), `password`, `device_name`? | 200 `{token, user}` · 422 onjuist · 429 te veel pogingen |
| POST | `/api/v1/register` | – | `email`, `username`, `full_name`, `password`, `password_confirmation`, `birth_date` (`JJJJ-MM-DD`), `device_name`? | 201 `{token, user}` · 422 `{message, errors}` |
| GET | `/api/v1/me` | token | – | 200 `{data: user}` |
| POST | `/api/v1/logout` | token | – | 204 |
| POST | `/api/v1/push-token` | token | `token` (FCM), `platform`? (`android`/`ios`) | 200 `{message}` · 422 |
| DELETE | `/api/v1/push-token` | token | `token` | 204 |

Een pushtoken hoort bij het API-token waarmee het is aangemeld: `logout` (of een verlopen API-token)
verwijdert het pushtoken ook. Zie "Pushmeldingen" in `09-android-app.md`.

`user` (`UserResource`): `id`, `username`, `full_name`, `initials`, `email`, `about_me`, `birth_date`,
`xp`, `rank`.

Foutantwoord: `{"message": "…"}`, bij validatie ook `errors` per veld (de eerste melding staat in
`message`, net als op de site).

### Rate limits

- `login`/`register`: 10 verzoeken per minuut per IP-adres (`api-guest`), plus de inlogbeveiliging van de
  site (5 mislukte pogingen per account, 30 per IP-adres per 15 minuten).
- Ingelogd: 120 verzoeken per minuut per gebruiker (`api`).

## Lokaal testen

Met Herd draait de API op `https://project-in-beweging.test/api/v1`. Voorbeeld (Git Bash):

```bash
curl -k -X POST https://project-in-beweging.test/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"login":"testaccount","password":"…","device_name":"curl"}'

curl -k https://project-in-beweging.test/api/v1/me -H "Authorization: Bearer <token>"
```

Gebruik een tijdelijk testaccount en verwijder het daarna (zie `AGENTS.md`).

Een Android-emulator of telefoon kan `project-in-beweging.test` niet zelf bereiken. Draai voor de app
`npm run api` in `android/` (proxy naar Herd); de emulator gebruikt dan `http://10.0.2.2:8000/api/v1`.
Zie `09-android-app.md`.
