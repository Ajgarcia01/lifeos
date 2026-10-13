# Module — Today

Route: `/today`

## Purpose

The primary home screen. It should answer what is happening today, what is pending and what deserves attention soon without feeling like a business dashboard.

## Sections

1. Greeting: time-aware greeting, user name and current local date.
2. Today's events: chronological local + synchronized Google events.
3. Things to keep in mind: derived alerts.
4. Pending tasks: incomplete personal tasks, completable inline.
5. Upcoming important items: maximum 3–5 relevant future items.
6. Lightweight health snapshot when useful.

## Alert types

- document expiration
- birthday
- upcoming trip
- due/overdue task
- health-goal progress

## Backend

`TodayController` must remain thin. Use `TodayService::buildFor(User $user)` (or an equivalently clear design) to aggregate domains.

Suggested response shape:

```json
{
    "date": "...",
    "events": [],
    "tasks": [],
    "alerts": [],
    "upcoming": [],
    "health": {}
}
```

## Acceptance criteria

- Events are in chronological order.
- Completing a task updates the screen correctly.
- Alerts are derived from source data rather than duplicated manually.
- User timezone is respected.
- The page remains visually light and useful with little/no data.

## General acceptance

- Data is scoped to the authenticated user.
- Validation errors are clear.
- Empty state is useful.
- Destructive actions require confirmation.
- Desktop and mobile layouts are usable.
- Important behavior has automated tests.
