<?php

namespace App\Policies;

use App\Models\StaffProfile;
use App\Models\User;

class StaffProfilePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isPlatformWide()
            || ($actor->tenantContext()->hasBranchMembership()
                || $actor->tenantContext()->hasInstitutionMembership())
                && $actor->hasPermission('staff.view');
    }

    public function view(User $actor, StaffProfile $staff): bool
    {
        return $actor->isPlatformWide()
            || ($actor->tenantContext()->canAccessInstitution($staff->institution_id)
                && ($staff->branch_id === null
                    || $actor->tenantContext()->canAccessBranch($staff->branch_id))
                && $actor->hasPermission('staff.view'));
    }

    public function create(User $actor): bool
    {
        return $actor->isPlatformWide()
            || $actor->hasPermission('staff.create');
    }

    public function update(User $actor, StaffProfile $staff): bool
    {
        return $actor->isPlatformWide()
            || ($actor->tenantContext()->canAccessInstitution($staff->institution_id)
                && ($staff->branch_id === null
                    || $actor->tenantContext()->canAccessBranch($staff->branch_id))
                && ($actor->hasPermission('staff.update') || $actor->hasPermission('staff.manage')));
    }

    public function updateStatus(User $actor, StaffProfile $staff): bool
    {
        return $this->update($actor, $staff);
    }

    public function transfer(User $actor, StaffProfile $staff): bool
    {
        return $actor->isPlatformWide()
            || ($actor->tenantContext()->canAccessInstitution($staff->institution_id)
                && ($staff->branch_id === null
                    || $actor->tenantContext()->canAccessBranch($staff->branch_id))
                && ($actor->hasPermission('staff.transfer')
                    || $actor->hasPermission('staff.manage')));
    }
}
