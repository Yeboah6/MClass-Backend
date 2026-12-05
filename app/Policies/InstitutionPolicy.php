<?php

namespace App\Policies;

use App\Models\Institution;
use App\Models\User;

class InstitutionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->hasInstitutionMembership()
                && $user->hasPermission('institutions.view'));
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Institution $institution): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessInstitution($institution->getKey())
                && $user->hasPermission('institutions.view'));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isPlatformWide();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Institution $institution): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessInstitution($institution->getKey())
                && $user->hasPermission('institutions.update'));
    }

    public function updateStatus(User $user, Institution $institution): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessInstitution($institution->getKey())
                && $user->hasPermission('institutions.suspend'));
    }

    public function viewMembers(User $user, Institution $institution): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessInstitution($institution->getKey())
                && $user->hasPermission('institution_members.manage'));
    }

    public function manageMembers(User $user, Institution $institution): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessInstitution($institution->getKey())
                && ($user->hasPermission('institution_members.manage')
                    || $user->hasPermission('institutions.manage')));
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Institution $institution): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessInstitution($institution->getKey())
                && $user->hasPermission('institutions.manage'));
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Institution $institution): bool
    {
        return $this->delete($user, $institution);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Institution $institution): bool
    {
        return $this->delete($user, $institution);
    }
}
