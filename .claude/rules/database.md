# Database Rules

- MySQL 8+.
- Every personal/owned record must have a clear ownership path to `users`.
- Add foreign keys and indexes for common ownership/date/external-id queries.
- Use `nullable` deliberately.
- Use cascade deletes only where child data has no independent meaning.
- Prefer real columns/enums over dumping stable domain data into JSON.
- JSON is appropriate for flexible external metadata.
- Migrations must be reversible when practical.
- Never use destructive database reset commands against an unconfirmed environment.
- Store timestamps consistently; interpret/display using user timezone.
- When schema changes affect existing data, define migration/backfill behavior explicitly.
