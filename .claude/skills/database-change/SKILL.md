# Skill — Database Change

Use for schema/model changes.

1. Read `.claude/rules/database.md` and the relevant module spec.
2. Inspect current migrations/schema/models before designing the change.
3. Decide ownership, nullability, indexes, foreign keys and deletion behavior explicitly.
4. Consider existing-data migration/backfill behavior.
5. Create reversible migration when practical.
6. Update model casts/enums/relationships/factories.
7. Update validation and tests.
8. Run focused tests and database-related quality checks.
9. Never use destructive reset commands on an unconfirmed environment.
