<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;

class BranchMembershipPolicy
{
    public function viewAny(User $actor, Branch $branch): bool
    {
        return $actor->isPlatformWide()
            || ($actor->tenantContext()->canAccessBranch($branch->getKey())
                && $actor->hasPermission('branch_members.manage'));
    }

    public function manage(User $actor, Branch $branch): bool
    {
        return $actor->isPlatformWide()
            || ($actor->tenantContext()->canAccessBranch($branch->getKey())
                && ($actor->hasPermission('branch_members.manage')
                    || $actor->hasPermission('branches.manage')));
    }
}
