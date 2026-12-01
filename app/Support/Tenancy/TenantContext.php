<?php

namespace App\Support\Tenancy;

use App\Models\Branch;
use App\Models\User;

class TenantContext
{
    public function __construct(private readonly User $user) {}

    public static function for(User $user): self
    {
        return new self($user);
    }

    public function isPlatformWide(): bool
    {
        return $this->user->roles()
            ->get()
            ->contains(
                fn ($role) => $role->scope === 'platform'
                    && $role->pivot->institution_id === null
                    && $role->pivot->branch_id === null,
            );
    }

    public function hasPermission(string $permission): bool
    {
        return $this->user->roles()
            ->whereHas('permissions', fn ($query) => $query
                ->where('slug', $permission)
                ->where('is_active', true))
            ->exists();
    }

    public function canAccessInstitution(int $institutionId): bool
    {
        if ($this->isPlatformWide()) {
            return true;
        }

        return $this->user->institutions()
            ->whereKey($institutionId)
            ->exists()
            || $this->user->roles()
                ->wherePivot('institution_id', $institutionId)
                ->exists();
    }

    public function canAccessBranch(int $branchId): bool
    {
        if ($this->isPlatformWide()) {
            return true;
        }

        if ($this->user->branches()->whereKey($branchId)->exists()) {
            return true;
        }

        if ($this->user->roles()->wherePivot('branch_id', $branchId)->exists()) {
            return true;
        }

        $branch = Branch::find($branchId);

        if ($branch === null) {
            return false;
        }

        return $this->user->roles()
            ->wherePivot('institution_id', $branch->institution_id)
            ->wherePivot('branch_id', null)
            ->exists();
    }

    public function hasInstitutionMembership(): bool
    {
        return $this->user->institutions()->exists()
            || $this->user->roles()->whereNotNull('user_role.institution_id')->exists();
    }

    public function hasBranchMembership(): bool
    {
        return $this->user->branches()->exists()
            || $this->user->roles()->whereNotNull('user_role.branch_id')->exists();
    }
}
