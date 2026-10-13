# Module — Personal Calendar

Route: `/calendar`

## Purpose

Provide a personal monthly/weekly calendar combining local events and read-only Google Calendar events.

## Local event entity

`personal_events`

- id
- user_id
- title
- description nullable
- starts_at
- ends_at nullable
- all_day boolean
- location nullable
- category
- source (`local` | `google`)
- external_id nullable
- metadata json nullable
- timestamps

Suggested categories: social, family, sport, health, travel, leisure, personal, appointment, other.

## Local behavior

- create, edit, delete local events;
- categorize events;
- configurable visual category treatment;
- use a calendar library such as FullCalendar when it improves UX.

## Google Calendar V1

- OAuth 2.0 with minimal read-only calendar scope;
- encrypted refresh token;
- automatic access-token refresh;
- sync upcoming/relevant events;
- update existing external events and avoid duplicates;
- source remains `google`;
- Google events are not editable from Life OS in V1.

Suggested persistence: `google_accounts` with user ownership, Google email, encrypted tokens, token expiry, scopes and sync metadata.

Provide:

- reusable sync Job;
- `php artisan google:calendar-sync` command;
- scheduler execution (initially hourly);
- manual sync action in Settings.

## Acceptance criteria

- Local events CRUD works.
- Google and local origins are visually distinguishable.
- Repeated syncs do not duplicate events.
- Tokens never reach frontend props/logs.
- Disconnecting Google safely removes/invalidates the connection according to documented behavior.

## General acceptance

- Data is scoped to the authenticated user.
- Validation errors are clear.
- Empty state is useful.
- Destructive actions require confirmation.
- Desktop and mobile layouts are usable.
- Important behavior has automated tests.
