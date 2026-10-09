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
- [ ] Create Laravel 13 application with official Vue starter kit.
- [ ] Configure PHP 8.4, Vue 3, TypeScript, Inertia 3, Tailwind 4.
- [ ] Configure MySQL.
- [ ] Install/configure Pest, Pint and Laravel Boost.
- [ ] Establish `.env.example` without secrets.
- [ ] Confirm local dev/build/test commands.

Exit: clean authenticated starter app builds and tests successfully.

## Phase 1 — Foundation & Auth
- [ ] Keep/configure Laravel authentication.
- [ ] Disable/protect open registration if desired for initial deployment.
- [ ] Create Life OS application layout and navigation.
- [ ] Implement profile preferences: timezone, language, date format, week start, units.
- [ ] Establish shared UI components, empty states, toasts and confirmation pattern.
- [ ] Create initial factories/seeders.

Exit: application shell is usable desktop/mobile and user ownership conventions are established.

## Phase 2 — Events, Tasks & Today
Specs: `calendar.md`, `tasks.md`, `today.md`.
- [ ] Local personal events CRUD.
- [ ] Personal tasks CRUD + completion.
- [ ] Today aggregation service/page.
- [ ] Basic alerts/upcoming logic from currently available data.

Exit: Today provides a useful daily view using real local data.

## Phase 3 — Health & Habits
Specs: `health.md`, `habits.md`.
- [ ] Health goals.
- [ ] Workouts CRUD.
- [ ] Weekly workout summary.
- [ ] Habits and habit logs.
- [ ] Surface relevant progress in Today.

## Phase 4 — Trips & Leisure
Spec: `trips.md`.
- [ ] Trips CRUD.
- [ ] Trip detail/timeline.
- [ ] Trip items/reservations.
- [ ] Related tasks.
- [ ] Upcoming trip alerts in Today.

## Phase 5 — Personal Life, Documents & Memory
Specs: `people.md`, `documents.md`, `memory.md`.
- [ ] People and birthdays.
- [ ] Document/renewal tracking.
- [ ] Private file handling if enabled.
- [ ] Memories, tags, search/filter.
- [ ] Cross-module Today alerts.

## Phase 6 — Google Calendar
Specs: `calendar.md`, `settings.md`.
- [ ] Google OAuth connect/callback/disconnect.
- [ ] Secure token persistence.
- [ ] Read-only calendar synchronization job.
- [ ] Artisan sync command.
- [ ] Scheduler integration.
- [ ] Manual “sync now”.
- [ ] Sync metadata/status in Settings.

## Phase 7 — V1 Hardening
- [ ] Full authorization audit.
- [ ] Validation/error-state audit.
- [ ] Test missing edge cases.
- [ ] Responsive/mobile pass.
- [ ] Accessibility sanity pass.
- [ ] Seed realistic demo data.
- [ ] README installation/deployment/integration instructions.
- [ ] Production environment checklist.

## Phase 8 — V1 Release Candidate
- [ ] Fresh install from README succeeds.
- [ ] Migration + seed succeeds.
- [ ] Full test suite passes.
- [ ] Production build passes.
- [ ] Scheduler/queue instructions verified.
- [ ] Google external setup documented.
- [ ] Known limitations listed.

V1 is complete when every phase above is complete and all global quality gates pass.
