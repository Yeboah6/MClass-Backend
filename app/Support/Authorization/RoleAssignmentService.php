<?php

namespace App\Support\Authorization;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleAssignmentService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function assign(User $actor, User $target, Role $role, array $scope, Request $request): array
    {
        $institutionId = isset($scope['institution_id']) ? (int) $scope['institution_id'] : null;
        $branchId = isset($scope['branch_id']) ? (int) $scope['branch_id'] : null;

        if ($role->scope === 'platform') {
            if (! $actor->isPlatformWide()) {
                throw ValidationException::withMessages(['role' => ['Only platform administrators may grant platform roles.']]);
            }
            $institutionId = null;
            $branchId = null;
        } elseif ($role->scope === 'institution') {
            if ($institutionId === null || (! $actor->isPlatformWide() && ! $actor->tenantContext()->canAccessInstitution($institutionId))) {
                throw ValidationException::withMessages(['institution_id' => ['A valid authorized institution is required.']]);
            }
            $branchId = null;
        } elseif ($role->scope === 'branch') {
            $branch = $branchId ? Branch::find($branchId) : null;
            if ($branch === null || $institutionId !== (int) $branch->institution_id ||
                (! $actor->isPlatformWide() && ! $actor->tenantContext()->canAccessBranch($branchId))) {
                throw ValidationException::withMessages(['branch_id' => ['A valid authorized branch and institution are required.']]);
            }
        } else {
            throw ValidationException::withMessages(['role' => ['Unsupported role scope.']]);
        }

        if (! $actor->isPlatformWide()) {
            foreach ($role->permissions as $permission) {
                if (! $actor->hasPermission($permission->slug)) {
                    throw ValidationException::withMessages(['role' => ['You cannot grant permissions beyond your authority.']]);
                }
            }
        }

        $existing = $target->roles()
            ->wherePivot('role_id', $role->getKey())
            ->wherePivot('institution_id', $institutionId)
            ->wherePivot('branch_id', $branchId)
            ->exists();
        if ($existing) {
            throw ValidationException::withMessages(['role' => ['The role is already assigned at this scope.']]);
        }

        $assignmentId = $target->roles()->attach(
            $role->getKey(),
            [
                'institution_id' => $institutionId,
                'branch_id' => $branchId,
                'assigned_by' => $actor->getKey(),
            ],
        );
        $assignment = DB::table('user_role')
            ->where('user_id', $target->getKey())
            ->where('role_id', $role->getKey())
            ->where(function ($query) use ($institutionId, $branchId): void {
                $query->where('institution_id', $institutionId)
                    ->where('branch_id', $branchId);
            })
            ->latest('id')
            ->first();

        $this->auditLogger->log(
            action: 'auth.role.assigned',
            actor: $actor,
            subject: $target,
            request: $request,
            metadata: [
                'role_id' => $role->getKey(),
                'institution_id' => $institutionId,
                'branch_id' => $branchId,
            ],
        );

        return [
            'role_id' => $role->getKey(),
            'institution_id' => $institutionId,
            'branch_id' => $branchId,
            'assignment_id' => $assignment?->id ?? null,
        ];
    }

    public function remove(User $actor, User $target, int $roleAssignmentId, Request $request): void
    {
        $assignment = DB::table('user_role')->where('id', $roleAssignmentId)->where('user_id', $target->getKey())->first();
        if (! $assignment) {
            throw ValidationException::withMessages(['role_assignment' => ['The role assignment was not found.']]);
        }

        if (! $actor->isPlatformWide()) {
            if ($assignment->institution_id !== null && ! $actor->tenantContext()->canAccessInstitution((int) $assignment->institution_id)) {
                throw ValidationException::withMessages(['role_assignment' => ['You cannot remove this role assignment.']]);
            }
            if ($assignment->branch_id !== null && ! $actor->tenantContext()->canAccessBranch((int) $assignment->branch_id)) {
                throw ValidationException::withMessages(['role_assignment' => ['You cannot remove this role assignment.']]);
            }
        }

        DB::table('user_role')->where('id', $roleAssignmentId)->delete();
        $this->auditLogger->log(
            action: 'auth.role.removed',
            actor: $actor,
            subject: $target,
            request: $request,
            metadata: ['role_assignment_id' => $roleAssignmentId, 'role_id' => $assignment->role_id],
        );
    }
}
