# Institution Management

Institutions are managed through `/api/v1/institutions`.

The existing `slug` column is the institution code exposed as `code` by API
resources. This avoids an unsupported database schema change.

## Endpoints

- `GET /api/v1/institutions`
- `POST /api/v1/institutions`
- `GET /api/v1/institutions/{institution}`
- `PUT /api/v1/institutions/{institution}`
- `PATCH /api/v1/institutions/{institution}/status`
- `GET /api/v1/institutions/{institution}/branches`
- `GET /api/v1/institutions/{institution}/members`
- `POST /api/v1/institutions/{institution}/members`
- `PUT /api/v1/institutions/{institution}/members/{user}`
- `DELETE /api/v1/institutions/{institution}/members/{user}`
- `POST /api/v1/institutions/{institution}/logo`
- `DELETE /api/v1/institutions/{institution}/logo`

## Authorization

Institution creation is restricted to platform-wide administrators.
Institution viewing and updates require tenant membership and the relevant
institution permission. Status changes require `institutions.suspend` or
platform-wide access.
