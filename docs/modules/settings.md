# Module — Settings

Route: `/settings`

## Profile

- name
- timezone
- language

## Preferences

- start of week
- date format
- units

## Google

- connect account
- show connected account
- last successful synchronization
- synchronization status/errors suitable for the user
- sync now
- disconnect

Never show access/refresh tokens.

## Notifications

Prepare simple preferences for future reminders, but push notifications are not required in V1.

Potential fields/settings:

- daily summary enabled/time
- document reminders
- birthday reminders
- trip reminders

## Acceptance criteria

- Preference changes affect relevant screens/calculations.
- Google operations have clear success/error states.
- Secrets are never rendered to the client.

## General acceptance

- Data is scoped to the authenticated user.
- Validation errors are clear.
- Empty state is useful.
- Destructive actions require confirmation.
- Desktop and mobile layouts are usable.
- Important behavior has automated tests.
