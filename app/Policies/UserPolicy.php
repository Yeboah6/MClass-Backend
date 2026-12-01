<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isPlatformWide() || $actor->hasPermission('users.view');
    }

    public function view(User $actor, User $target): bool
    {
        if ($actor->isPlatformWide()) {
            return true;
        }
        if (! $actor->hasPermission('users.view')) {
            return false;
        }

        return $actor->tenantContext()->canAccessInstitution($target->institutions()->value('institutions.id'))
            || $target->branches()->whereIn('branches.id', $actor->branches()->pluck('branches.id'))->exists();
    }

    public function create(User $actor): bool
    {
        return $actor->isPlatformWide() || $actor->hasPermission('users.create');
    }

    public function update(User $actor, User $target): bool
    {
        if ($target->isPlatformWide() && ! $actor->isPlatformWide()) {
            return false;
        }

        return $actor->isPlatformWide() || $actor->hasPermission('users.update');
    }

    public function updateStatus(User $actor, User $target): bool
    {
        if ($target->isPlatformWide() && ! $actor->isPlatformWide()) {
            return false;
        }

        return $actor->isPlatformWide()
            || $actor->hasPermission('users.suspend')
            || $actor->hasPermission('users.update');
    }
}
