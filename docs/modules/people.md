# Module — People / Personal Life

Route: `/life`

## Purpose

Keep lightweight context about important people, birthdays and personal reminders. This must not become a CRM.

## Person

Suggested fields:

- user_id
- name
- relationship nullable
- birthday nullable
- phone nullable
- email nullable
- notes nullable
- last_seen_at nullable
- timestamps

## UX

A person card/detail should feel human: name, relationship, birthday, notes and related personal tasks where useful.

## Today integration

Upcoming birthdays may produce alerts/reminders.

## Acceptance criteria

- Birthday handling supports dates where year may be unknown if the chosen schema supports it; otherwise document the limitation.
- Contact fields are optional.
- No sales/customer concepts exist.

## General acceptance

- Data is scoped to the authenticated user.
- Validation errors are clear.
- Empty state is useful.
- Destructive actions require confirmation.
- Desktop and mobile layouts are usable.
- Important behavior has automated tests.
