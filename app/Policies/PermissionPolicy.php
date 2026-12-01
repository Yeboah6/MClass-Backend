<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\User;

class PermissionPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isPlatformWide() || $actor->hasPermission('permissions.manage');
    }

    public function view(User $actor, Permission $permission): bool
    {
        return $this->viewAny($actor);
    }
}
