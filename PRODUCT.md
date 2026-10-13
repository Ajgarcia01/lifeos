# Life OS — Product Specification

## Product vision

Life OS is a private application for organizing personal life in one place and answering three basic questions:

- What do I have today?
- What is pending?
- What should I keep in mind soon?

It should feel closer to a modern personal productivity application than to an ERP dashboard.

## Core principles

1. Personal first: everything is designed around everyday life.
2. Useful without AI: no core flow depends on an AI provider.
3. Calm UI: avoid dense tables, KPI-heavy dashboards and corporate styling.
4. One source of context: events, tasks, trips, birthdays, documents and health goals can surface in Today.
5. Progressive automation: start with explicit/manual data, then add integrations.
6. Multi-user ready: V1 may be used by one person, but records are owned by users.

## Explicitly out of scope for V1

- Work/client/project management
- CRM / ERP
- Personal finance, accounting, banking or investments
- Full Gmail integration
- Apple Health
- Strava
- Medical analytics
- Autonomous AI agents inside the product
- Complex automations
- Microservices / Kubernetes

## V1 modules

1. Today
2. Personal Calendar
3. Tasks
4. Health & Sport
5. Habits
6. Trips & Leisure
7. People / Personal Life
8. Documents & Renewals
9. Personal Memory
10. Settings
11. Google Calendar read synchronization

Detailed behavior lives in `docs/modules/`.

## UX direction

The application should be:

- modern, clean and spacious;
- responsive and pleasant on mobile;
- card-based where appropriate;
- clear with empty states and readable forms;
- restrained in borders, visual noise and analytics.

Conceptual references: Notion, Linear, Apple Health, Things and Arc. Do not copy any product literally.

### Suggested primary navigation

- Today
- Calendar
- Health
- Trips
- Life
- Documents
- Memory
- Settings

Mobile may use bottom navigation for the highest-frequency sections.

## Cross-module behavior

Today aggregates useful information from multiple domains without duplicating ownership of that data.

Tasks may optionally be related to another entity such as a trip, document, person or goal.

Upcoming dates such as birthdays, trips and document expirations may produce Today alerts.

Google Calendar events are read-only in V1 and should be distinguishable from local events.

## V1 success criteria

A user can:

- sign in;
- understand their day from `/today`;
- create/manage personal events and tasks;
- record workouts, goals and habits;
- organize trips and reservations/items;
- keep lightweight information about important people;
- track personal documents and expiration reminders;
- save/search personal memories;
- connect Google Calendar and see synchronized events;
- comfortably use the application on mobile.
