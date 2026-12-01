<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;

class BranchPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isPlatformWide()
            || $user->tenantContext()->hasBranchMembership()
            || $user->hasPermission('branches.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Branch $branch): bool
    {
        return $user->tenantContext()->canAccessBranch($branch->getKey())
            || $user->hasPermission('branches.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('branches.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Branch $branch): bool
    {
        return ($user->tenantContext()->canAccessBranch($branch->getKey())
            && $user->hasPermission('branches.update'))
            || $user->hasPermission('branches.update-all');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Branch $branch): bool
    {
        return ($user->tenantContext()->canAccessBranch($branch->getKey())
            && $user->hasPermission('branches.delete'))
            || $user->hasPermission('branches.delete-all');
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
