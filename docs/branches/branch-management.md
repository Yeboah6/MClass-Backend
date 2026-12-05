# Branch Management

Branches belong to institutions and are managed through `/api/v1/branches`.

## Endpoints

- `GET /api/v1/branches`
- `POST /api/v1/branches`
- `GET /api/v1/branches/{branch}`
- `PUT /api/v1/branches/{branch}`
- `PATCH /api/v1/branches/{branch}/status`
- `GET /api/v1/branches/{branch}/staff`
- `GET /api/v1/branches/{branch}/members`
- `POST /api/v1/branches/{branch}/members`
- `DELETE /api/v1/branches/{branch}/members/{user}`

Branch codes are unique within their institution. Creating or moving branch
records cannot bypass the parent institution relationship.
