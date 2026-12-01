# Backend Architecture

## Runtime

MCLASS uses Laravel 13, PHP 8.5, MySQL, Sanctum, and a separate ReactJS SPA.
The backend exposes versioned JSON API routes under `/api/v1`.

## Organization

The foundation uses Laravel controllers, dedicated API support utilities,
Form Requests, API Resources, policies, middleware, and domain services.
Controllers remain thin and delegate business operations to services.

## Core patterns

- API responses use `App\Support\Api\ApiResponse`.
- Exception rendering is centralized in `bootstrap/app.php`.
- Sanctum is configured for stateful SPA authentication.
- Tenant scope is represented through the existing database relationships.
- Policies and middleware perform server-side authorization.
- Database migrations are the established source of truth and are not recreated.
