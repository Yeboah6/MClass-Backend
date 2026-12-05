# Tenant Isolation

Institution and branch isolation uses the existing database relationships:

- `institution_user`
- `branch_user`
- `user_role`
- `staff_profiles`

Backend authorization must validate both tenant scope and permission scope.
Frontend values are never authorization evidence.

Cross-institution staff profiles and branch assignments are rejected.
Staff transfers are restricted to branches within the staff profile institution.
