<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Roles\AssignRolePermissionsRequest;
use App\Http\Requests\Roles\StoreRoleRequest;
use App\Http\Requests\Roles\UpdateRoleRequest;
use App\Http\Resources\Roles\RoleResource;
use App\Models\Role;
use App\Support\Api\ApiResponse;
use App\Support\Authorization\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RoleController extends Controller
{
    public function index(Request $request, RoleService $service): JsonResponse
    {
        Gate::authorize('viewAny', Role::class);
        $roles = $service->paginate($request->user(), (int) $request->integer('per_page', 15));

        return ApiResponse::success(
            RoleResource::collection($roles->getCollection()),
            'Roles retrieved.',
            ['current_page' => $roles->currentPage(), 'last_page' => $roles->lastPage(), 'per_page' => $roles->perPage(), 'total' => $roles->total()],
        );
    }

    public function store(StoreRoleRequest $request, RoleService $service): JsonResponse
    {
        Gate::authorize('create', Role::class);
        $role = $service->create($request->user(), $request->validated(), $request);

        return ApiResponse::success(new RoleResource($role), 'Role created.', status: 201);
    }

    public function show(Role $role): JsonResponse
    {
        Gate::authorize('view', $role);
        $role->load('permissions');

        return ApiResponse::success(new RoleResource($role), 'Role retrieved.');
    }

    public function update(UpdateRoleRequest $request, Role $role, RoleService $service): JsonResponse
    {
        Gate::authorize('update', $role);
        $updated = $service->update($request->user(), $role, $request->validated(), $request);

        return ApiResponse::success(new RoleResource($updated), 'Role updated.');
    }

    public function destroy(Request $request, Role $role, RoleService $service): JsonResponse
    {
        Gate::authorize('delete', $role);
        $service->delete($request->user(), $role, $request);

        return ApiResponse::success(null, 'Role deleted.');
    }

    public function permissions(AssignRolePermissionsRequest $request, Role $role, RoleService $service): JsonResponse
    {
        Gate::authorize('assignPermissions', $role);
        $updated = $service->syncPermissions(
            $request->user(),
            $role,
            $request->validated('permission_ids'),
            $request,
        );

        return ApiResponse::success(new RoleResource($updated), 'Role permissions updated.');
    }
}
