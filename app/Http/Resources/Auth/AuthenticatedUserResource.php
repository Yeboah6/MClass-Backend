<?php

namespace App\Http\Resources\Auth;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthenticatedUserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        $roleAssignments = $user->roles->map(function ($role): array {
            return [
                'id' => $role->getKey(),
                'name' => $role->name,
                'slug' => $role->slug,
                'scope' => $role->scope,
                'institution_id' => $role->pivot->institution_id,
                'branch_id' => $role->pivot->branch_id,
                'is_active' => (bool) $role->is_active,
            ];
        })->values();

        $permissions = Permission::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query
                ->whereIn('roles.id', $roleAssignments->pluck('id'))
                ->where('roles.is_active', true))
            ->distinct()
            ->orderBy('slug')
            ->pluck('slug')
            ->values();

        $activeInstitutionId = $request->session()->get('mclass.active_institution_id');
        $activeBranchId = $request->session()->get('mclass.active_branch_id');

        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'status' => $user->status,
            'profile_image' => $user->avatar_path,
            'email_verified_at' => $user->email_verified_at,
            'last_login_at' => $user->last_login_at,
            'must_change_password' => (bool) $user->must_change_password,
            'staff_profile' => $user->staffProfile ? [
                'employee_number' => $user->staffProfile->employee_number,
                'department' => $user->staffProfile->department,
                'job_title' => $user->staffProfile->job_title,
                'employment_type' => $user->staffProfile->employment_type,
                'employment_status' => $user->staffProfile->employment_status,
                'institution_id' => $user->staffProfile->institution_id,
                'branch_id' => $user->staffProfile->branch_id,
            ] : null,
            'institution_memberships' => $user->institutions->map(fn ($institution) => [
                'id' => $institution->getKey(),
                'name' => $institution->name,
                'status' => $institution->pivot->membership_status,
                'employee_number' => $institution->pivot->employee_number,
                'joined_at' => $institution->pivot->joined_at,
            ])->values(),
            'branch_memberships' => $user->branches->map(fn ($branch) => [
                'id' => $branch->getKey(),
                'name' => $branch->name,
                'institution_id' => $branch->institution_id,
                'status' => $branch->pivot->assignment_status,
                'assigned_at' => $branch->pivot->assigned_at,
            ])->values(),
            'role_assignments' => $roleAssignments,
            'effective_permissions' => $permissions,
            'active_context' => [
                'institution_id' => is_numeric($activeInstitutionId) ? (int) $activeInstitutionId : null,
                'branch_id' => is_numeric($activeBranchId) ? (int) $activeBranchId : null,
            ],
        ];
    }
}
