# Life OS — Technical Architecture

## Baseline stack

### Backend

- PHP 8.4
- Laravel 13
- MySQL 8+
- Laravel Scheduler
- Laravel Queues (database driver initially; Redis may be introduced when justified)
- Laravel Socialite / Google OAuth integration where appropriate
- Laravel Boost for agent-assisted development
- Pest 4 for tests
- Laravel Pint for formatting

### Frontend

- Vue 3
- Composition API
- TypeScript
- Inertia 3
- Tailwind CSS 4
- shadcn-vue as a component foundation, customized to the Life OS visual language
- Vite

## Application style

Use Laravel as a full-stack monolith with Inertia. Do not create a separate REST API unless a future client genuinely requires one.

## Backend responsibilities

### Controllers

HTTP orchestration only:

- receive validated requests;
- call an Action/Service when needed;
- return redirects/Inertia responses.

### Form Requests

Validation plus request-level authorization when appropriate.

### Policies

Record-level authorization. A user must never read or mutate another user's private data.

### Actions

Use for one concrete operation with meaningful domain behavior, e.g. `CompleteTask`, `CreateTrip`, `DisconnectGoogleAccount`.

### Services

Use for coordination/aggregation/integrations, e.g.:

- `TodayService`
- `GoogleCalendarService`
- `GoogleOAuthService`
- `DocumentReminderService`

Do not create a service that merely wraps one Eloquent call.

### Jobs

Use for work that can run asynchronously, especially external synchronization and scheduled work.

### Events / Listeners

Use only when decoupling is beneficial and the flow remains understandable.

### DTOs

Optional. Use only when typed boundaries between layers justify them.

### Queries

For reusable complex query logic, prefer model scopes first; introduce dedicated query objects only when complexity warrants it.

## Frontend organization

Prefer the official Laravel Vue starter-kit conventions:

```text
resources/js/
├── components/
├── composables/
├── layouts/
├── lib/
├── pages/
└── types/
```

Guidelines:

- pages orchestrate screen-level behavior;
- reusable UI lives in components;
- reusable reactive behavior belongs in composables;
- shared domain interfaces/types belong in `types`;
- avoid mega-components;
- do not introduce a global store unless shared client state genuinely needs one; prefer server props and local/composable state first.

## Data model principles

- Use normal Laravel bigint IDs unless a specific feature requires UUIDs.
- Every owned personal table includes `user_id` where applicable.
- Add indexes to ownership, external IDs and queried date/status columns.
- Use foreign keys and sensible deletion behavior.
- Use PHP backed enums for stable domain states/categories when helpful.
- Use JSON only for genuinely flexible external metadata, not to avoid schema design.
- Store timestamps in UTC; render using the user's timezone.

## Integrations

### Google Calendar V1

- OAuth 2.0, never API keys for private calendars.
- Minimal read-only scope.
- Refresh token encrypted at rest.
- Never expose tokens to Vue.
- Synchronization implemented through a reusable Job + Artisan command.
- External events deduplicated by external identifier/account/calendar context.
- No Google Calendar writes in V1.

### AI

Core features must not depend on AI.
Do not add AI until a concrete V1+ feature needs it. Prefer Laravel's first-party AI tooling at that point and hide provider-specific behavior behind a small application boundary.

## Files / documents

Personal document files must use private storage with authorization on download. Validate MIME types and size. Sensitive identifiers should not be exposed unnecessarily.

## Testing strategy

- Feature tests for user-visible flows and authorization.
- Unit tests for meaningful isolated domain/service logic.
- Factories for domain entities.
- Mock external Google APIs.
- Prefer behavior tests over testing framework internals.

## Non-goals

- Repository layer by default
- CQRS
- Event sourcing
- Microservices
- Premature caching
- Premature Redis dependency
- Kubernetes
