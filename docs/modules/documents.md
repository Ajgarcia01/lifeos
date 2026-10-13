# Module — Documents & Renewals

Route: `/documents`

## Purpose

Track important personal documents and renewal/expiration dates.

## Entity

`personal_documents`

- user_id
- name
- type
- identifier nullable
- issued_at nullable
- expires_at nullable
- reminder_days_before nullable
- file_path nullable
- notes nullable
- timestamps

Types: dni, passport, driving_license, insurance, vehicle, home, medical, other.

## Reminders

When `expires_at` enters the configured reminder window, expose a Today alert.

## File security

If uploads are enabled:

- private storage only;
- authorized download/controller or signed private delivery mechanism;
- strict validation of MIME/size;
- never expose storage paths publicly;
- avoid logging sensitive identifiers.

## Acceptance criteria

- Expiration reminders calculate correctly.
- Files cannot be accessed by another user.
- Missing expiration dates are supported.

## General acceptance

- Data is scoped to the authenticated user.
- Validation errors are clear.
- Empty state is useful.
- Destructive actions require confirmation.
- Desktop and mobile layouts are usable.
- Important behavior has automated tests.
