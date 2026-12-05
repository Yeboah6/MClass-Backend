# MCLASS Backend

MCLASS is a Laravel REST API for a separate ReactJS single-page application.

## Technology stack

- PHP 8.5
- Laravel 13
- MySQL
- Laravel Sanctum
- Pest

## Installation

1. Install dependencies:

   ```powershell
   composer install
   npm install
   ```

2. Create the local environment file:

   ```powershell
   copy .env.example .env
   php artisan key:generate
   ```

3. Configure MySQL in `.env`, then run:

   ```powershell
   php artisan migrate
   php artisan db:seed
   ```

4. Start the backend:

   ```powershell
   php artisan serve
   ```

## Environment configuration

Set `APP_URL`, `FRONTEND_URL`, MySQL credentials, `SANCTUM_STATEFUL_DOMAINS`,
`CORS_ALLOWED_ORIGINS`, and session cookie settings in `.env`.

Production deployments must use HTTPS and set `SESSION_SECURE_COOKIE=true`.
Cross-site cookie deployments may require `SESSION_SAME_SITE=none`.
Do not commit `.env` or credentials.

## API architecture

Application endpoints use `/api/v1`. Authentication and access-control
endpoints are documented in `docs/`. Phase 2 includes login/logout, password
workflows, email verification, users, profiles, roles, permissions, and
institution/branch context selection.

## Authentication

The backend uses Sanctum for a separate React SPA using cookies and CSRF.
The React client requests `/sanctum/csrf-cookie`, logs in through
`POST /api/v1/auth/login`, and sends credentialed requests with cookies.
Do not store session tokens or passwords in browser storage.

## Tenant isolation

Tenant access uses existing institution, branch, role, permission, and user
pivot records. Policies and `institution.access` / `branch.access` middleware
must validate tenant ownership; frontend restrictions are not authorization.

## Testing

```powershell
php artisan test --compact
php artisan test --compact tests/Feature/Api/V1/FoundationTest.php
```

Phase 3 institution, branch, staff, membership, and transfer tests are in:

```text
tests/Feature/Api/V1/
```

## Development commands

```powershell
php artisan route:list
php artisan migrate:status
php artisan config:clear
vendor/bin/pint --dirty --format agent
```
