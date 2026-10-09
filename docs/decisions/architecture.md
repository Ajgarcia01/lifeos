# Architecture Decision Log

Significant decisions should be appended here. Do not rewrite history silently.

## ADR-001 — Full-stack Laravel + Inertia
Status: accepted

Use one Laravel application with Vue through Inertia instead of maintaining a separate API and SPA.

## ADR-002 — Modern Laravel baseline
Status: accepted

Start on Laravel 13 / PHP 8.4. Prefer framework conventions and version-specific documentation.

## ADR-003 — TypeScript frontend
Status: accepted

Use TypeScript for Vue application code and shared domain props/types.

## ADR-004 — AI is optional
Status: accepted

No V1 core behavior may require an AI provider.

## ADR-005 — Google Calendar is read-only in V1
Status: accepted

Synchronization reads private Google Calendar data into the Life OS experience; the application does not create/update/delete Google Calendar events in V1.

## ADR-006 — Simple architecture first
Status: accepted

Use Eloquent, Form Requests, Policies, Actions and Services pragmatically. No repository layer, microservices, CQRS or event sourcing without a demonstrated need.

## ADR-007 — Private ownership by default
Status: accepted

Personal entities belong to a user and must be protected by authorization even if the first deployment is effectively single-user.

## ADR-008 — Starter kit and local toolchain
Status: accepted

The application was bootstrapped from the official `laravel/vue-starter-kit` (Laravel 13, Inertia 3, Vue 3, TypeScript, Tailwind 4, Fortify, Wayfinder) with registration, two-factor authentication and password confirmation enabled. Passkeys and email verification were removed to keep the personal app simple; they can be re-enabled through Fortify later.

- PHP 8.4 is required. On the development machine it lives at `C:\php84\php.exe` (the default `php` on PATH is an older XAMPP 8.2 build).
- The local database is the XAMPP MariaDB 10.4 server (MySQL-compatible). Production targets MySQL 8+. Migrations avoid MariaDB/MySQL-specific features so both work.
- Automated tests run against in-memory SQLite (`phpunit.xml`) for speed and isolation; they never touch the development database.
- Pest 4 is the test runner. The starter kit's PHPUnit-style tests are kept as-is (Pest runs them); new tests use Pest syntax.
- Laravel Boost is installed for agent-assisted development (MCP only; project guidelines remain in `CLAUDE.md`).
- `Route::redirect` is avoided in web routes because Wayfinder's generated TypeScript does not yet support the `QUERY` HTTP verb Laravel 13 registers for redirect routes.
