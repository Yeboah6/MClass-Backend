# Phase 1 Setup

## Purpose

Phase 1 establishes the Laravel API foundation, authentication infrastructure,
tenant and authorization boundaries, health endpoint, tests, and documentation.

## Completed foundation

- Laravel 13 API V1 routing.
- Centralized JSON success and error responses.
- Sanctum stateful API middleware and CSRF support.
- Credentialed CORS configuration.
- Tenant context helpers, institution/branch middleware, and policies.
- `GET /api/v1/health`.
- Foundation Pest tests.

## Database safety

The approved database migrations and existing models, roles, and pivot tables
remain in place. Phase 1 does not recreate or redesign the database.

## Phase 2 prerequisites

Phase 2 will implement login, logout, password reset, account recovery,
authenticated user resources, role and permission endpoints, and the concrete
institution and branch management flows.
