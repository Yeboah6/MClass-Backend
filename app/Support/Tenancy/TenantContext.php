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
        $institutionId = session('mclass.active_institution_id');
        $branchId = session('mclass.active_branch_id');

        $roles = $this->user->roles()
            ->where(fn ($query) => $query
                ->where(fn ($platform) => $platform
                    ->where('roles.scope', 'platform')
                    ->whereNull('user_role.institution_id')
                    ->whereNull('user_role.branch_id'))
                ->orWhere(function ($institution) use ($institutionId): void {
                    $institution->where('roles.scope', 'institution');
                    if (is_numeric($institutionId)) {
                        $institution->where('user_role.institution_id', (int) $institutionId);
                    } else {
                        $institution->whereNotNull('user_role.institution_id');
                    }
                })
                ->orWhere(function ($branch) use ($branchId): void {
                    $branch->where('roles.scope', 'branch');
                    if (is_numeric($branchId)) {
                        $branch->where('user_role.branch_id', (int) $branchId);
                    } else {
                        $branch->whereNotNull('user_role.branch_id');
                    }
                }));

        return $roles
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
