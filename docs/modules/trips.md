# Module — Trips & Leisure

Route: `/trips`

## Trip

Suggested fields:

- user_id
- name
- destination
- starts_on
- ends_on
- description nullable
- status (`planned`, `booked`, `active`, `completed`, `cancelled`)
- cover_image nullable
- timestamps

## Trip item

Suggested fields:

- trip_id
- type
- title
- starts_at nullable
- ends_at nullable
- location nullable
- booking_reference nullable
- url nullable
- notes nullable
- metadata json nullable
- timestamps

Types: flight, train, bus, hotel, restaurant, activity, ticket, transport, other.

## UX

Each trip has a detail screen grouping relevant items (transport, accommodation, reservations/activities) and related pending tasks.

## Today integration

Upcoming/active trips may surface in Today. Avoid noisy alerts far in advance unless useful.

## Acceptance criteria

- Trip date validation is coherent.
- Trip items remain scoped through the parent trip/user.
- Detail view remains useful even with a small number of items.

## General acceptance

- Data is scoped to the authenticated user.
- Validation errors are clear.
- Empty state is useful.
- Destructive actions require confirmation.
- Desktop and mobile layouts are usable.
- Important behavior has automated tests.
