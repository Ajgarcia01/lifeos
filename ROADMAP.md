# Life OS — V1 Roadmap

Claude should execute phases sequentially and continue automatically after each successful quality gate.

## Global phase quality gate

Before marking any phase complete:

- relevant acceptance criteria pass;
- authorization/validation covered;
- tests pass;
- `vendor/bin/pint --test` passes;
- frontend type-check/build passes;
- obvious responsive issues are fixed;
- no known critical regression remains.

## Phase 0 — Bootstrap

- [x] Create Laravel 13 application with official Vue starter kit.
- [x] Configure PHP 8.4, Vue 3, TypeScript, Inertia 3, Tailwind 4.
- [x] Configure MySQL.
- [x] Install/configure Pest, Pint and Laravel Boost.
- [x] Establish `.env.example` without secrets.
- [x] Confirm local dev/build/test commands.

Exit: clean authenticated starter app builds and tests successfully.

## Phase 1 — Foundation & Auth

- [x] Keep/configure Laravel authentication.
- [x] Disable/protect open registration if desired for initial deployment.
- [x] Create Life OS application layout and navigation.
- [x] Implement profile preferences: timezone, language, date format, week start, units.
- [x] Establish shared UI components, empty states, toasts and confirmation pattern.
- [x] Create initial factories/seeders.

Exit: application shell is usable desktop/mobile and user ownership conventions are established.

Progress: Phase 0 and Phase 1 complete (2026-10-09). Registration can be closed with `REGISTRATION_ENABLED=false`.

## Phase 2 — Events, Tasks & Today

Specs: `calendar.md`, `tasks.md`, `today.md`.

- [x] Local personal events CRUD.
- [x] Personal tasks CRUD + completion.
- [x] Today aggregation service/page.
- [x] Basic alerts/upcoming logic from currently available data.

Exit: Today provides a useful daily view using real local data.

Progress: complete (2026-10-09). Calendar month view + day agenda, tasks with filters/quick add, Today aggregation via `TodayService`.

## Phase 3 — Health & Habits

Specs: `health.md`, `habits.md`.

- [x] Health goals.
- [x] Workouts CRUD.
- [x] Weekly workout summary.
- [x] Habits and habit logs.
- [x] Surface relevant progress in Today.

Progress: complete (2026-10-09). Health page with weekly summary (user week start/timezone), habits weekly grid, goals with progress, workouts history; Today shows a health snapshot and goal alerts.

## Phase 4 — Trips & Leisure

Spec: `trips.md`.

- [x] Trips CRUD.
- [x] Trip detail/timeline.
- [x] Trip items/reservations.
- [x] Related tasks.
- [x] Upcoming trip alerts in Today.

Progress: complete (2026-10-09). Trips list grouped by phase, trip detail with day-by-day itinerary (floating local times), bookings CRUD, linked tasks, Today trip alerts (respecting the trip reminder preference).

## Phase 5 — Personal Life, Documents & Memory

Specs: `people.md`, `documents.md`, `memory.md`.

- [x] People and birthdays.
- [x] Document/renewal tracking.
- [x] Private file handling if enabled.
- [x] Memories, tags, search/filter.
- [x] Cross-module Today alerts.

Progress: complete (2026-10-11). People with birthdays (year optional, 29 Feb handled), documents with encrypted identifiers, expiry reminders and private file upload/download, memories with per-user tags and literal text search; Today alerts for birthdays and documents (respecting reminder preferences).

## Phase 6 — Google Calendar

Specs: `calendar.md`, `settings.md`.

- [x] Google OAuth connect/callback/disconnect.
- [x] Secure token persistence.
- [x] Read-only calendar synchronization job.
- [x] Artisan sync command.
- [x] Scheduler integration.
- [x] Manual “sync now”.
- [x] Sync metadata/status in Settings.

Progress: complete (2026-10-11). Socialite OAuth (read-only calendar scope, offline access), encrypted tokens with automatic refresh, `SyncGoogleCalendar` job + `google:calendar-sync` command scheduled hourly, deduplicated upserts and deletion mirroring, Settings > Google Calendar page with status/sync now/disconnect. Live Google credentials still have to be configured (see README).

## Phase 7 — V1 Hardening

- [x] Full authorization audit.
- [x] Validation/error-state audit.
- [x] Test missing edge cases.
- [x] Responsive/mobile pass.
- [x] Accessibility sanity pass.
- [x] Seed realistic demo data.
- [x] README installation/deployment/integration instructions.
- [x] Production environment checklist.

Progress: complete (2026-10-11). QA + code review agents audited the app; fixes: authorization before validation (no id-existence oracle), owner-scoped linked tasks, write-only document identifiers, account deletion removes files and revokes Google, safer tag slugs, Google refresh/lock/queueing fixes, overnight events, keyboard focus and calendar grid semantics. Demo seeder (`php artisan db:seed`), README with installation, deployment, Google setup and production checklist.

## Phase 8 — V1 Release Candidate

- [x] Fresh install from README succeeds.
- [x] Migration + seed succeeds.
- [x] Full test suite passes.
- [x] Production build passes.
- [x] Scheduler/queue instructions verified.
- [x] Google external setup documented.
- [x] Known limitations listed.

V1 is complete when every phase above is complete and all global quality gates pass.

Progress: complete (2026-10-11). Clean install from the README in a fresh directory: composer install, migrate, seed, npm ci, build, typecheck and the full suite (175 tests) pass; migrations roll back cleanly; `schedule:list` shows the hourly Google sync. Known limitations and Google setup are documented in README.md. **V1 release candidate ready.**
