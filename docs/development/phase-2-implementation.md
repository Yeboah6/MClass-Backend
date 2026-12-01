# Phase 2 Implementation

Phase 2 implements authentication, password management, email verification,
user and profile management, role and permission management, scoped role
assignments, active tenant context, authorization policies, audit logging,
and Phase 2 tests.

Run migrations and seeders:

```powershell
php artisan migrate
php artisan db:seed
php artisan test --compact
vendor/bin/pint --dirty --format agent
```
