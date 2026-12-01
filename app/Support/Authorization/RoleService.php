<?php

namespace App\Support\Authorization;

use App\Models\Role;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;

class RoleService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function paginate(User $actor, int $perPage = 15)
    {
        $query = Role::query()->withCount('users')->latest('id');
        if (! $actor->isPlatformWide()) {
            $institutionIds = $actor->institutions()->pluck('institutions.id');
            $query->where(function ($query) use ($institutionIds): void {
                $query->whereNull('institution_id')
                    ->orWhereIn('institution_id', $institutionIds);
            });
        }

        return $query->paginate($perPage);
    }

    public function create(User $actor, array $data, Request $request): Role
    {
        $role = Role::create([
            ...$data,
            'is_system' => false,
            'is_active' => true,
        ]);
        $this->auditLogger->log(action: 'auth.role.created', actor: $actor, subject: $role, request: $request);

        return $role;
    }

    public function update(User $actor, Role $role, array $data, Request $request): Role
    {
        $role->update($data);
        $this->auditLogger->log(action: 'auth.role.updated', actor: $actor, subject: $role, request: $request);

        return $role->fresh();
    }

    public function delete(User $actor, Role $role, Request $request): void
    {
        $this->auditLogger->log(action: 'auth.role.deleted', actor: $actor, subject: $role, request: $request);
        $role->delete();
    }

    public function syncPermissions(User $actor, Role $role, array $permissionIds, Request $request): Role
    {
        $before = $role->permissions()->pluck('permissions.id')->all();
        $role->permissions()->sync($permissionIds);
        $this->auditLogger->log(
            action: 'auth.role.permissions.updated',
            actor: $actor,
            subject: $role,
            request: $request,
            oldValues: ['permission_ids' => $before],
            newValues: ['permission_ids' => $permissionIds],
        );

        return $role->fresh('permissions');
    }
}
