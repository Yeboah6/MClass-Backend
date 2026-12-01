# Roles and Permissions

Roles and permissions are database records. Platform, institution, and branch
scopes are supported through the `user_role` pivot.

An actor cannot assign a role outside their allowed scope or grant permissions
they do not possess. System roles cannot be modified or deleted by ordinary
administrators.
