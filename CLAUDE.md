# Life OS — Claude Code Operating Instructions

## Mission

Build Life OS: a personal web application that centralizes the user's personal life, calendar, health/sport, travel, people, documents, tasks, habits and memories.

Life OS is not an ERP, CRM, finance system or work-management tool. The interface must feel personal, calm and lightweight.

The application must remain fully useful without AI. AI is an optional enhancement layer only.

## Source of truth

Before implementing anything, consult the relevant documents:

1. `PRODUCT.md` — product boundaries and principles.
2. `ARCHITECTURE.md` — technical architecture and stack.
3. `ROADMAP.md` — implementation order and quality gates.
4. `docs/modules/*.md` — functional specification for each module.
5. `.claude/rules/*.md` — engineering rules.

When documents conflict, use this priority:
`CLAUDE.md` > `PRODUCT.md` > `ARCHITECTURE.md` > module specification > implementation detail.

Do not silently change product scope or architecture. Record significant architectural decisions in `docs/decisions/architecture.md`.

## Autonomous mode

The intended workflow is autonomous development of the complete V1.

When asked to build the project or continue the roadmap:

1. Inspect the repository and current project state.
2. Determine the first incomplete phase in `ROADMAP.md`.
3. Read every specification relevant to that phase.
4. Use the architect agent for non-trivial changes.
5. Implement backend and frontend using the appropriate agents when useful.
6. Add/update tests during implementation, not at the end of the whole project.
7. Run the phase quality gate.
8. Fix failures before continuing.
9. Run QA/review.
10. Update the roadmap checklist/progress notes.
11. Continue automatically to the next phase.

Do not ask for confirmation between phases unless genuinely blocked by missing credentials, unavailable external services, destructive production operations, or an unresolved product contradiction.

## Engineering principles

- Prefer simple Laravel conventions over custom abstractions.
- Controllers handle HTTP concerns, not business workflows.
- Use Form Requests for validation and Policies for authorization.
- Use Actions for focused business operations.
- Use Services only when coordinating meaningful domain/integration logic.
- Use Jobs for asynchronous work.
- Use Events/Listeners only when decoupling adds clear value.
- Use DTOs only when typed data transport meaningfully improves clarity.
- Do not introduce repositories by default when Eloquent is sufficient.
- Do not introduce microservices.
- Do not over-engineer.
- Avoid giant controllers, giant Vue components and duplicated logic.
- Every personal record must be scoped to its owner when applicable.

## Safety

Never perform destructive operations against unknown or production databases.
Never expose secrets, OAuth tokens, refresh tokens or private documents to the frontend or logs.
Never run `migrate:fresh`, destructive SQL, force-pushes or destructive Git commands unless the current task explicitly requires it and the environment is confirmed safe.

## Definition of Done

A feature/phase is complete only when:

- acceptance criteria are met;
- authorization and validation are present;
- tests for important behavior exist and pass;
- PHP formatting/static checks configured in the project pass;
- frontend type-check/build passes;
- no obvious regression remains;
- responsive behavior is acceptable;
- relevant documentation is updated.

## Default quality commands

Use the actual project scripts if they differ, but the intended checks are:

```bash
vendor/bin/pint --test
php artisan test
npm run typecheck
npm run build
```

If Laravel Boost is installed, use it to inspect project state and version-specific Laravel documentation rather than guessing framework behavior.

## Communication

During autonomous execution, keep summaries concise. Report blockers immediately. At completion, provide:

- phases completed;
- tests/checks run;
- external setup still required;
- known limitations.
