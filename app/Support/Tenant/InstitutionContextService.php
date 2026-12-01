<?php

namespace App\Support\Tenant;

use App\Models\Branch;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InstitutionContextService
{
    public function institutions(User $user)
    {
        if ($user->isPlatformWide()) {
            return Institution::query()->where('status', '!=', 'inactive')->get();
        }

        return $user->institutions()
            ->wherePivot('membership_status', 'active')
            ->get();
    }

    public function branches(User $user, int $institutionId)
    {
        if (! $user->isPlatformWide() && ! $user->tenantContext()->canAccessInstitution($institutionId)) {
            throw ValidationException::withMessages(['institution_id' => ['You cannot access this institution.']]);
        }
        if ($user->isPlatformWide()) {
            return Branch::query()->where('institution_id', $institutionId)->get();
        }

        return $user->branches()
            ->where('branches.institution_id', $institutionId)
            ->wherePivot('assignment_status', 'active')
            ->get();
    }

    public function setContext(User $user, int $institutionId, ?int $branchId, Request $request): array
    {
        if (! $user->isPlatformWide() && ! $user->tenantContext()->canAccessInstitution($institutionId)) {
            throw ValidationException::withMessages(['institution_id' => ['You cannot access this institution.']]);
        }
        if (! Institution::whereKey($institutionId)->exists()) {
            throw ValidationException::withMessages(['institution_id' => ['The institution was not found.']]);
        }
        if ($branchId !== null) {
            $branch = Branch::find($branchId);
            if ($branch === null || (int) $branch->institution_id !== $institutionId ||
                (! $user->isPlatformWide() && ! $user->tenantContext()->canAccessBranch($branchId))) {
                throw ValidationException::withMessages(['branch_id' => ['You cannot access this branch in the selected institution.']]);
            }
        }

        $request->session()->put('mclass.active_institution_id', $institutionId);
        $request->session()->put('mclass.active_branch_id', $branchId);

        return ['institution_id' => $institutionId, 'branch_id' => $branchId];
    }
}
