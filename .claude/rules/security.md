# Security Rules

- Treat all Life OS data as private personal data.
- Enforce authentication and ownership authorization.
- CSRF protection remains enabled.
- Mass assignment must be controlled.
- OAuth credentials live in environment configuration.
- Refresh/access tokens are encrypted at rest and never exposed to Vue/logs.
- Uploaded personal documents use private storage and authorized access.
- Validate upload type and size.
- Avoid storing unnecessary sensitive identifiers.
- Do not leak exception details/secrets in production UI.
- Destructive actions require deliberate confirmation.
- Never weaken security merely to make an automated test pass.
