# Module — Health & Sport

Route: `/health`

## Scope

Manual fitness/wellness tracking, not medical analytics.

## Health goals

Suggested fields:

- user_id
- title
- description nullable
- type
- target_value nullable
- unit nullable
- target_date nullable
- status

Types: running, strength, habit, race, health, other.

## Workouts

Suggested fields:

- user_id
- workout_date
- type
- title
- distance_km nullable
- duration_seconds nullable
- calories nullable
- rpe nullable
- notes nullable

Types: running, strength, cycling, walking, swimming, mobility, other.

## UI

- workout CRUD;
- goals CRUD;
- weekly summary: sessions, kilometers where relevant, current weekly target and next goal/race;
- simple cards/charts only when they improve comprehension.

## Acceptance criteria

- Weekly calculations use the user's configured start-of-week/timezone.
- Different workout types do not require irrelevant fields.
- No medical diagnosis/analytics are presented.

## General acceptance

- Data is scoped to the authenticated user.
- Validation errors are clear.
- Empty state is useful.
- Destructive actions require confirmation.
- Desktop and mobile layouts are usable.
- Important behavior has automated tests.
