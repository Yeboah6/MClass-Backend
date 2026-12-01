# Session Management

MCLASS uses the Laravel `web` session guard and Sanctum stateful API protection.
React must use credentialed JSON requests and the configured CORS origins.

Production settings should use HTTPS, `SESSION_SECURE_COOKIE=true`,
`SESSION_HTTP_ONLY=true`, and an appropriate `SESSION_SAME_SITE` value.
Other sessions are removed after password changes; password resets invalidate
all sessions for the affected user.
