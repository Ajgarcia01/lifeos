# Module — Personal Memory

Route: `/memory`

## Purpose

Store small pieces of information the user wants to remember later.

Examples:

- a restaurant dish/spice preference;
- clothing sizing notes;
- hotel impressions;
- useful personal observations.

## Entities

`memories`

- user_id
- title nullable
- content
- category nullable
- happened_at nullable
- metadata json nullable
- timestamps

`tags`

- id, user_id (preferred for private tag namespaces), name, slug, timestamps

`memory_tag`

- memory_id, tag_id

## Behavior

- create/edit/delete;
- search basic text;
- filter by tags;
- optional happened date;
- no AI dependency in V1.

## Acceptance criteria

- Search returns only current user's memories.
- Tag uniqueness is scoped appropriately to the user.
- Memory remains lightweight, not a full knowledge-management suite.

## General acceptance

- Data is scoped to the authenticated user.
- Validation errors are clear.
- Empty state is useful.
- Destructive actions require confirmation.
- Desktop and mobile layouts are usable.
- Important behavior has automated tests.
