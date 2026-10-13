# Life OS V1 — Implementation plan (architect output)

Reference plan produced before implementation. ADRs in `architecture.md` record the binding decisions; this file explains the intended shape.

## Schema summary

All owned tables: `user_id` → `users` (cascade on delete), timestamps.

- **users**: timezone, locale, date_format, week_starts_on (0 Sun / 1 Mon / 6 Sat), units, notification preference flags.
- **personal_events**: title, description, location, category, source (`local`/`google`), starts_at (UTC for timed events), ends_at, all_day (all-day events stored as floating dates, `ends_at` = inclusive last day), google_account_id (nullable, cascade), calendar_id, external_id, metadata json. Unique (google_account_id, calendar_id, external_id). Index (user_id, starts_at).
- **personal_tasks**: title, description, priority, category, due_date + due_time (user-local wall clock), completed_at, nullable morph `related` (trip, document, person, health_goal) enforced through `Relation::enforceMorphMap` and an ownership validation rule. Related deletion nulls the relation.
- **health_goals**: title, description, type, status (active/achieved/abandoned), target_value, current_value, unit, target_date.
- **workouts**: workout_date (local date), type, title, distance_km, duration_seconds, calories, rpe (1–10), notes.
- **habits** / **habit_logs**: unique (habit_id, log_date); toggle semantics.
- **trips** / **trip_items**: trip dates validated; items scoped via parent trip; item times are floating local times.
- **people**: birthday_month, birthday_day, birth_year (all nullable) so the year may be unknown.
- **personal_documents**: identifier encrypted at rest, issued_on, expires_on, reminder_days_before (default 30), private file columns.
- **memories**, **tags** (unique user_id+slug), **memory_tag**.
- **google_accounts**: one per user, encrypted tokens, sync metadata.

## Authorization

One policy per top-level model using a shared `OwnsResource` helper returning 404 for foreign records. Queries go through the user's relations; `user_id` is never mass-assigned from requests. Child records use scoped bindings.

## Today

`TodayService::buildFor(User)` returns date, greeting, events, tasks, alerts, upcoming, health. Alert windows live in `config/lifeos.php`.

## Known risk areas

Timezones (today/week boundaries), Feb 29 birthdays, Google all-day exclusive end dates and cancellations, duplicate habit logs, cross-user related entities, document file access, LIKE escaping in memory search.
