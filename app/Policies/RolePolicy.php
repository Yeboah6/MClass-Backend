<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isPlatformWide() || $actor->hasPermission('roles.view');
    }

    public function view(User $actor, Role $role): bool
    {
        return $actor->isPlatformWide()
            || $actor->hasPermission('roles.view')
            || $actor->tenantContext()->canAccessInstitution((int) $role->institution_id);
    }

    public function create(User $actor): bool
    {
        return $actor->isPlatformWide() || $actor->hasPermission('roles.create');
    }

    public function update(User $actor, Role $role): bool
    {
        if ($role->is_system) {
            return $actor->isPlatformWide();
        }

        return $actor->isPlatformWide()
            || $actor->hasPermission('roles.update')
            || $role->institution_id !== null && $actor->tenantContext()->canAccessInstitution($role->institution_id);
    }

    public function delete(User $actor, Role $role): bool
    {
        return ! $role->is_system && $this->update($actor, $role);
    }

    public function assignPermissions(User $actor, Role $role): bool
    {
        return $this->update($actor, $role);
    }
}
