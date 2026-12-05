# Staff Management

Staff profiles are linked to existing user accounts. User authentication,
roles, account status, and sessions remain on the `users` model.

The existing `staff_profiles` table stores employment identity and employment
details.

## Directory and profile endpoints

- `GET /api/v1/staff`
- `POST /api/v1/staff`
- `GET /api/v1/staff/{staff}`
- `PUT /api/v1/staff/{staff}`
- `PATCH /api/v1/staff/{staff}/status`
- `GET /api/v1/staff/{staff}/memberships`
- `POST /api/v1/staff/{staff}/transfers`

The directory supports name/email/employee-number search and filters for
institution, branch, department, job title, employment type, employment status,
sorting, and pagination.
