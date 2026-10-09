# Testing Rules

- Use Pest 4 unless project constraints require otherwise.
- Add/update tests in the same phase as the behavior.
- Feature tests cover routes, validation, authorization and user-visible workflows.
- Unit tests cover meaningful isolated domain/service behavior.
- Always test cross-user access denial for private resources where relevant.
- Mock Google/external APIs; tests must not depend on live credentials/network calls.
- Use factories instead of brittle manual fixture setup.
- Do not mark a phase complete with failing tests.
- Prefer high-value behavior tests over testing framework implementation details.
