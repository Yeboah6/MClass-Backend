# Authentication Flow

- The React SPA calls `GET /sanctum/csrf-cookie` before login.
- `POST /api/v1/auth/login` authenticates email or unique username.
- Active, unlocked accounts receive the web session.
- Successful login regenerates the session and returns an authenticated user resource.
- `GET /api/v1/auth/me` returns the current profile, memberships, assignments, permissions, and context.
- `GET /api/v1/auth/status` reports whether a session is authenticated.
- `POST /api/v1/auth/logout` requires authentication, audits the event, invalidates the session, and regenerates the CSRF token.
