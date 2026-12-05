<?php

namespace App\Policies;

use App\Models\Institution;
use App\Models\User;

class InstitutionMembershipPolicy
{
    public function viewAny(User $actor, Institution $institution): bool
    {
        return $actor->isPlatformWide()
            || ($actor->tenantContext()->canAccessInstitution($institution->getKey())
                && $actor->hasPermission('institution_members.manage'));
    }

    public function manage(User $actor, Institution $institution): bool
    {
        return $actor->isPlatformWide()
            || ($actor->tenantContext()->canAccessInstitution($institution->getKey())
                && ($actor->hasPermission('institution_members.manage')
                    || $actor->hasPermission('institutions.manage')));
    }
}
