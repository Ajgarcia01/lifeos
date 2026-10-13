# Module — Habits

Habits may live as a subsection of Health in V1.

## Entities

`habits`

- id, user_id, name, description nullable, frequency, target_per_week nullable, active, timestamps

`habit_logs`

- id, habit_id, user_id, log_date, completed, value nullable, notes nullable

Examples: drink water, read, train, sleep 7h, no alcohol, stretch.

## UX

Provide a simple weekly view. Completing/logging a habit should be fast, especially on mobile.

## Acceptance criteria

- Duplicate daily logs are prevented/handled coherently where the habit semantics require one log per day.
- Weekly progress is understandable without enterprise-style analytics.

## General acceptance

- Data is scoped to the authenticated user.
- Validation errors are clear.
- Empty state is useful.
- Destructive actions require confirmation.
- Desktop and mobile layouts are usable.
- Important behavior has automated tests.
