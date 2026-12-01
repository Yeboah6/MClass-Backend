# Tenant Isolation

## Data model

MCLASS uses a shared database with institution and branch boundaries:

- `institution_user` connects users to institutions.
- `branch_user` connects users to branches.
- `user_role` carries optional institution and branch scope.
- `roles` and `permissions` define database-driven authorization.

## Enforcement

Tenant-sensitive operations must combine:

- Policies for domain authorization.
- `institution.access` or `branch.access` middleware for route ownership.
- Service-layer ownership and relationship checks.
- Explicit institution or branch filtering in queries.

The `TenantContext` helper provides reusable platform, institution, branch,
and permission checks. It does not replace policy or service validation.
Platform-wide access is granted through database scope and permissions only;
it is not based on frontend state or hardcoded role names.
