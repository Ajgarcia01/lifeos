# Backend Rules

Applies to Laravel/PHP work.

- Follow Laravel 13 conventions before inventing custom patterns.
- Controllers are thin HTTP adapters.
- Validation belongs in Form Requests for non-trivial writes.
- Authorization belongs in Policies/Gates and scoped queries as defense in depth.
- Prefer Eloquent relationships/scopes before repositories.
- Actions represent concrete operations; Services represent meaningful orchestration/integration.
- Keep methods small and names explicit.
- Use PHP enums for stable domain states/categories where they improve type safety.
- Avoid magic strings duplicated across the codebase.
- Do not expose models/fields blindly when explicit Inertia props/resources improve safety.
- Never log secrets/tokens.
- Add tests with behavior changes.
