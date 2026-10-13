# Module — Personal Tasks

Tasks are a cross-cutting capability rather than a heavy standalone project-management module.

## Entity

`personal_tasks`

- id
- user_id
- title
- description nullable
- due_at nullable
- priority (`low`, `normal`, `high`)
- category
- completed_at nullable
- optional polymorphic relation to another Life OS entity
- timestamps

Suggested categories: personal, social, family, health, sport, travel, home, documents, leisure, other.

## Behavior

- create/edit/delete;
- mark complete/reopen;
- show relevant pending items in Today;
- allow optional relation to Trip, Document, Person or Goal when it improves context;
- do not evolve into Jira/Trello/project management.

## Acceptance criteria

- Completion can be performed from Today.
- Due/overdue behavior respects timezone.
- Relation is optional and authorization-safe.

## General acceptance

- Data is scoped to the authenticated user.
- Validation errors are clear.
- Empty state is useful.
- Destructive actions require confirmation.
- Desktop and mobile layouts are usable.
- Important behavior has automated tests.
