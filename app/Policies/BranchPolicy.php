<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\Institution;
use App\Models\User;

class BranchPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->hasBranchMembership()
                && $user->hasPermission('branches.view'));
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Branch $branch): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessBranch($branch->getKey())
                && $user->hasPermission('branches.view'));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, ?Institution $institution = null): bool
    {
        if ($institution !== null &&
            ! $user->isPlatformWide() &&
            ! $user->tenantContext()->canAccessInstitution($institution->getKey())) {
            return false;
        }

        return $user->isPlatformWide()
            || ($user->hasPermission('branches.create') || $user->hasPermission('branches.manage'));
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Branch $branch): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessBranch($branch->getKey())
                && ($user->hasPermission('branches.update') || $user->hasPermission('branches.manage')));
    }

    public function updateStatus(User $user, Branch $branch): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessBranch($branch->getKey())
                && ($user->hasPermission('branches.manage') || $user->hasPermission('branches.update')));
    }

    public function viewMembers(User $user, Branch $branch): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessBranch($branch->getKey())
                && $user->hasPermission('branch_members.manage'));
    }

    public function manageMembers(User $user, Branch $branch): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessBranch($branch->getKey())
                && ($user->hasPermission('branch_members.manage')
                    || $user->hasPermission('branches.manage')));
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Branch $branch): bool
    {
        return $user->isPlatformWide()
            || ($user->tenantContext()->canAccessBranch($branch->getKey())
                && $user->hasPermission('branches.manage'));
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Branch $branch): bool
    {
        return $this->delete($user, $branch);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Branch $branch): bool
    {
        return $this->delete($user, $branch);
    }
}
