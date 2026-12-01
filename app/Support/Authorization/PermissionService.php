<?php

namespace App\Support\Authorization;

use App\Models\Permission;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;

class PermissionService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function paginate(int $perPage = 15)
    {
        return Permission::query()->latest('id')->paginate($perPage);
    }

    public function create(User $actor, array $data, Request $request): Permission
    {
        $permission = Permission::create([
            ...$data,
            'is_active' => true,
        ]);
        $this->auditLogger->log(
            action: 'auth.permission.created',
            actor: $actor,
            subject: $permission,
            request: $request,
        );

        return $permission;
    }
}
