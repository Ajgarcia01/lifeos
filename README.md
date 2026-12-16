# Life OS

A calm, private web app to organise personal life in one place: today's plan, calendar, tasks, health and habits, trips, people and birthdays, documents and renewals, and small things worth remembering. It works fully without AI.

Built with Laravel 13, Inertia 3, Vue 3 + TypeScript and Tailwind CSS 4. The interface is available in English and Spanish.

**[Leer en español](README.es.md)**

## Screenshots

All data shown is fictitious.

| Today                                        | Health                                         |
| -------------------------------------------- | ---------------------------------------------- |
| ![Today screen](docs/screenshots/today.webp) | ![Health screen](docs/screenshots/health.webp) |

| Calendar                                           | Trips                                        |
| -------------------------------------------------- | -------------------------------------------- |
| ![Calendar screen](docs/screenshots/calendar.webp) | ![Trips screen](docs/screenshots/trips.webp) |

<img src="docs/screenshots/today-mobile.webp" alt="Today screen on a phone" width="300">

## Modules

| Module    | Route        | What it does                                                                                                    |
| --------- | ------------ | --------------------------------------------------------------------------------------------------------------- |
| Today     | `/today`     | Greeting, today's events, pending tasks, derived reminders, next items, health snapshot                         |
| Calendar  | `/calendar`  | Month view + day agenda, local events, read-only Google Calendar events                                         |
| Tasks     | `/tasks`     | Personal to-dos with due date/time, priority, optional link to a trip, document, person or goal                 |
| Health    | `/health`    | Workouts, weekly summary, goals with progress, habits with a weekly grid                                        |
| Trips     | `/trips`     | Trips with a day-by-day itinerary of bookings and trip tasks                                                    |
| Life      | `/life`      | People, birthdays (year optional), notes                                                                        |
| Documents | `/documents` | IDs, insurance and renewals with expiry reminders and private file storage                                      |
| Memory    | `/memory`    | Small notes with tags and search                                                                                |
| Settings  | `/settings`  | Profile, preferences (timezone, language, date format, week start, units, reminders), Google Calendar, security |

## Requirements

- PHP 8.4 with the `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `intl` and `zip` extensions
- Composer 2
- Node.js 22+ and npm
- MySQL 8+ (MariaDB 10.4+ also works for local development)

## Local installation

```bash
git clone https://github.com/Ajgarcia01/lifeos.git life-os
cd life-os
composer install
cp .env.example .env
php artisan key:generate
```

Create an empty database (for example `life_os`) and set `DB_*` in `.env`, then:

```bash
php artisan migrate
php artisan db:seed          # optional: demo account
npm install
npm run build
```

Run the app (web server, queue worker, logs and Vite together):

```bash
composer run dev
```

Open http://localhost:8000. The demo account is `demo@lifeos.test` / `password`.

If the default `php` on your PATH is older than 8.4 (for example a XAMPP install), call PHP 8.4 explicitly (`/path/to/php8.4 artisan …`) and set `PHP_BINARY` in `.env` so Vite can regenerate the typed routes.

## Quality checks

```bash
php artisan test             # Pest test suite (in-memory SQLite, Google is always faked)
vendor/bin/pint --test       # PHP formatting
vendor/bin/phpstan analyse   # static analysis (Larastan)
npm run typecheck            # vue-tsc
npm run check                # lint + formatting
npm run build                # production build
```

## Background work

Google Calendar synchronization runs hourly from the scheduler and is executed by the queue worker.

- Local: `composer run dev` already starts a queue worker; also run `php artisan schedule:work` in another terminal if you want hourly syncs.
- Production: add a cron entry and a supervised queue worker:

```cron
* * * * * cd /path/to/life-os && php artisan schedule:run >> /dev/null 2>&1
```

```bash
php artisan queue:work --tries=1 --max-time=3600
```

Manual sync: `php artisan google:calendar-sync` (queues every account) or `php artisan google:calendar-sync --now` (runs immediately). Users can also press "Sync now" in Settings.

## Google Calendar setup (read-only)

1. Go to [Google Cloud Console](https://console.cloud.google.com/) and create (or pick) a project.
2. **APIs & Services → Library**: enable **Google Calendar API**.
3. **APIs & Services → OAuth consent screen**: choose _External_, fill in the app name and your email, add the scopes `openid`, `email` and `https://www.googleapis.com/auth/calendar.readonly`. While the app is in _Testing_ mode, add your Google account under _Test users_.
4. **APIs & Services → Credentials → Create credentials → OAuth client ID**, type **Web application**.
    - Authorized redirect URI: `${APP_URL}/settings/google/callback` (for local development: `http://localhost:8000/settings/google/callback`).
5. Copy the client ID and secret into `.env`:

```dotenv
GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your-client-secret
# Optional, defaults to ${APP_URL}/settings/google/callback
# GOOGLE_REDIRECT_URI=
```

6. Run `php artisan config:clear`, open **Settings → Integrations** and, on the Google Calendar card, press **Connect Google Calendar**.

Life OS only requests read-only access. Tokens are encrypted in the database and never sent to the browser. It syncs the primary calendar from 30 days ago to 180 days ahead (`GOOGLE_SYNC_PAST_DAYS`, `GOOGLE_SYNC_FUTURE_DAYS`). Disconnecting revokes the token and removes the synchronized copies; nothing is ever changed in Google.

## Production checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, a real `APP_URL` served over HTTPS.
- [ ] `APP_KEY` generated once and backed up. It encrypts document identifiers and Google tokens; losing it makes them unreadable.
- [ ] MySQL 8+ database with a dedicated user; regular backups of the database **and** `storage/app/private` (uploaded documents).
- [ ] `php artisan migrate --force` on deploy; never run `migrate:fresh` against production.
- [ ] `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan optimize`.
- [ ] Queue worker supervised (systemd/Supervisor) and the scheduler cron entry installed.
- [ ] `REGISTRATION_ENABLED=false` once your own account exists, so nobody else can sign up.
- [ ] `SESSION_SECURE_COOKIE=true` and a mail driver configured if you want password-reset emails.
- [ ] Google OAuth client redirect URI updated to the production URL; consent screen published or your account added as a test user.
- [ ] Web server document root points to `public/`; `storage/` and `bootstrap/cache` are writable but not web-accessible.

## Security notes

- Every personal record belongs to a user; other users' records answer 404.
- Uploaded documents live on the private disk (`storage/app/private/documents/{user}/…`) under random names, are validated (PDF/JPG/PNG/WebP, 10 MB max) and are only streamed to their owner.
- Document identifiers and Google tokens are encrypted at rest.
- Destructive actions ask for confirmation.

## Known limitations (V1)

- One Google account and only its primary calendar per user; Google events are read-only.
- No push/email notifications yet. Reminders appear on the Today screen; the daily summary preference is stored for future use.
- Trip item times are the destination's local time and are not converted between timezones.
- Recurring local events are not supported (Google recurring events are expanded during sync).
- Memory search is plain text matching (no fuzzy search).
- Trip cover images are not part of V1.
- Guest pages (login, registration) are shown in the default language; the user's language applies after login.

## Project documentation

- `PRODUCT.md`: product scope and principles
- `ARCHITECTURE.md`: technical architecture
- `ROADMAP.md`: phases and progress
- `docs/modules/`: functional specs per module
- `docs/decisions/architecture.md`: architecture decision records

## License

[MIT](LICENSE) © Jesús García Luque
