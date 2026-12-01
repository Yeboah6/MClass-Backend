# API Architecture

## Versioning

All application endpoints use `/api/v1`. Laravel routes are organized by
functional domain inside `routes/api.php`.

## Response format

Successful responses contain `success`, `message`, `data`, and `meta`.
Error responses contain `success`, `message`, and either `data` or `errors`.

Validation failures use HTTP 422. Authentication failures use HTTP 401,
authorization failures use HTTP 403, missing resources use HTTP 404, and
unexpected failures use HTTP 500.

## Health

`GET /api/v1/health` reports application and database availability in a
public-safe shape. Local and testing environments may include the environment
name. Production responses do not expose infrastructure details.
