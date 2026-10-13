# Architecture Decision Log

Significant decisions should be appended here. Do not rewrite history silently.

## ADR-001 — Full-stack Laravel + Inertia

Status: accepted

Use one Laravel application with Vue through Inertia instead of maintaining a separate API and SPA.

## ADR-002 — Modern Laravel baseline

Status: accepted

Start on Laravel 13 / PHP 8.4. Prefer framework conventions and version-specific documentation.

## ADR-003 — TypeScript frontend

Status: accepted

Use TypeScript for Vue application code and shared domain props/types.

## ADR-004 — AI is optional

Status: accepted

No V1 core behavior may require an AI provider.

## ADR-005 — Google Calendar is read-only in V1

Status: accepted

Synchronization reads private Google Calendar data into the Life OS experience; the application does not create/update/delete Google Calendar events in V1.

## ADR-006 — Simple architecture first

Status: accepted

Use Eloquent, Form Requests, Policies, Actions and Services pragmatically. No repository layer, microservices, CQRS or event sourcing without a demonstrated need.

## ADR-007 — Private ownership by default

Status: accepted

Personal entities belong to a user and must be protected by authorization even if the first deployment is effectively single-user.

## ADR-008 — Starter kit and local toolchain

Status: accepted

The application was bootstrapped from the official `laravel/vue-starter-kit` (Laravel 13, Inertia 3, Vue 3, TypeScript, Tailwind 4, Fortify, Wayfinder) with registration, two-factor authentication and password confirmation enabled. Passkeys and email verification were removed to keep the personal app simple; they can be re-enabled through Fortify later.

- PHP 8.4 is required. On the development machine it lives at `C:\php84\php.exe` (the default `php` on PATH is an older XAMPP 8.2 build).
- The local database is the XAMPP MariaDB 10.4 server (MySQL-compatible). Production targets MySQL 8+. Migrations avoid MariaDB/MySQL-specific features so both work.
- Automated tests run against in-memory SQLite (`phpunit.xml`) for speed and isolation; they never touch the development database.
- Pest 4 is the test runner. The starter kit's PHPUnit-style tests are kept as-is (Pest runs them); new tests use Pest syntax.
- Laravel Boost is installed for agent-assisted development (MCP only; project guidelines remain in `CLAUDE.md`).
- `Route::redirect` is avoided in web routes because Wayfinder's generated TypeScript does not yet support the `QUERY` HTTP verb Laravel 13 registers for redirect routes.

## ADR-009 — Local wall-clock dates for tasks

Status: accepted

Tasks store `due_date` (date) and `due_time` (time) as the user's local wall-clock values instead of a single UTC `due_at`. "Due today" and "overdue" are evaluated against the user's current local date/time, so they are correct in any timezone. Date-only columns use the `DateOnly` cast so they are stored as `Y-m-d` on every database driver.

## ADR-010 — Event time storage

Status: accepted

Timed events are stored in UTC and rendered in the user's timezone. All-day events are stored as floating dates (midnight, never converted) and `ends_at` is the inclusive last day. Google's exclusive all-day end date is converted when synchronizing.

## ADR-011 — Ownership authorization returns 404

Status: accepted

Every personal model has a policy built on the `OwnsResource` trait. Records owned by another user respond with 404 (not 403) so their existence is not revealed. Lists are always queried through the authenticated user's relations and `user_id` is never mass-assigned from request data. Google-sourced events are owned but read-only (403 on update/delete).

## ADR-012 — Derived Today alerts

Status: accepted

`TodayService::buildFor()` aggregates every module on each request; alerts are never stored. Reminder windows live in `config/lifeos.php`. The user's reminder preferences (documents, birthdays, trips) switch the corresponding alert types on or off.

## ADR-013 — Interface language

Status: accepted

The UI supports English and Spanish. English strings are translation keys (`t('...')` in Vue, `__()` in PHP); `lang/es.json` holds Spanish copy and is shared with Vue through Inertia. The user's `locale` preference selects the language after login; guest pages use the application default locale.

## ADR-014 — Optional task links via an enforced morph map

Status: accepted

Tasks may link to a trip, document, person or health goal through a nullable polymorphic relation. Allowed types are whitelisted in `App\Support\TaskRelations` and registered with `Relation::enforceMorphMap`; validation only accepts records owned by the current user. Deleting a linked record keeps the task and clears the link (`HasRelatedTasks`).

## ADR-015 — Birthdays without a year

Status: accepted

People store `birthday_month`, `birthday_day` and an optional `birth_year`. 29 February is accepted when the year is unknown and is celebrated on 28 February in non-leap years.

## ADR-016 — Private document files

Status: accepted

Document files are stored on the private `local` disk under `documents/{user_id}/{uuid}.{ext}` and are only streamed by `PersonalDocumentController@file` after policy checks; storage paths never reach the browser. Laravel's signed local-file serving is disabled. Identifiers are encrypted at rest with the `encrypted` cast.

## ADR-017 — Trip item times are floating

Status: accepted

Trip items store the destination's local wall-clock time without timezone conversion, matching how bookings are written. A metadata flag records whether a time was given so midnight is not confused with "no time".

## ADR-018 — Google Calendar integration without the Google SDK

Status: accepted

OAuth uses Laravel Socialite's Google driver (scopes `openid email calendar.readonly`, `access_type=offline`, `prompt=consent`). Calendar reads and token refreshes use Laravel's HTTP client against the REST endpoints (`GoogleCalendarClient`), which keeps dependencies small and makes tests easy to fake. Tests call `Http::preventStrayRequests()` so they can never reach Google.

- One Google account per user (`google_accounts.user_id` unique); tokens use the `encrypted` cast and are `$hidden`.
- `GoogleCalendarSync` mirrors a window (30 days back, 180 ahead; configurable) of the primary calendar with `singleEvents=true`. Rows are matched on (`google_account_id`, `calendar_id`, `external_id`) so repeated syncs never duplicate; cancelled or missing events inside the window are deleted locally.
- Failures are recorded on the account as `failed` (transient) or `reconnect` (revoked/invalid grant) with a user-safe message stored as a translation key; logs only include the exception class.
- `SyncGoogleCalendar` runs queued from the hourly scheduler (`WithoutOverlapping` per account) and synchronously for "Sync now" and right after connecting.
- Disconnecting revokes the token at Google (best effort) and deletes the account; its events cascade. Nothing is ever written to Google.

## ADR-019 — Authorization before validation

Status: accepted

Form Requests for owned records call the policy in `authorize()` (via `AuthorizesRouteModel`) so a request for another user's record answers 404 before validation runs; otherwise validation errors would reveal which ids exist. Controllers keep their own `Gate::authorize` calls as defense in depth. Pages that list linked tasks additionally filter by owner.

## ADR-020 — Write-only document identifiers

Status: accepted

Document lists only carry a masked identifier. The full value is fetched on demand from `documents/{document}/identifier` (owner-only, throttled, `no-store`). Editing leaves the identifier unchanged unless a new value is typed or removal is requested explicitly.

## ADR-021 — Account deletion cleans up outside the database

Status: accepted

`DeleteAccount` revokes the Google authorization and deletes the user's private document directory before deleting the user; database rows cascade.
