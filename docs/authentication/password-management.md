# Password Management

- `PUT /api/v1/auth/change-password` requires the current password.
- `POST /api/v1/auth/forgot-password` uses the password broker and returns a non-revealing response.
- `POST /api/v1/auth/reset-password` validates the token and email and updates the password.
- Password reset links expire after 60 minutes.
- Password reset notifications link to the separate React frontend.
- Password values are never written to audit logs.
