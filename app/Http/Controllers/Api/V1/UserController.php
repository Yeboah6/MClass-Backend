<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\AssignRoleRequest;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateAccountStatusRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Support\Api\ApiResponse;
use App\Support\Authorization\RoleAssignmentService;
use App\Support\User\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function roles(User $user): JsonResponse
    {
        Gate::authorize('view', $user);
        $user->load('roles');

        return ApiResponse::success($user->roles->map(fn ($role) => [
            'assignment_id' => $role->pivot->id,
            'role_id' => $role->getKey(),
            'name' => $role->name,
            'slug' => $role->slug,
            'scope' => $role->scope,
            'institution_id' => $role->pivot->institution_id,
            'branch_id' => $role->pivot->branch_id,
        ]), 'User roles retrieved.');
    }

    public function permissions(User $user): JsonResponse
    {
        Gate::authorize('view', $user);
        $permissions = $user->roles()
            ->where('roles.is_active', true)
            ->with('permissions')
            ->get()
            ->flatMap(fn ($role) => $role->permissions)
            ->where('is_active', true)
            ->unique('id')
            ->pluck('slug')
            ->values();

        return ApiResponse::success($permissions, 'User permissions retrieved.');
    }

    public function assignRole(AssignRoleRequest $request, User $user, RoleAssignmentService $service): JsonResponse
    {
        Gate::authorize('update', $user);
        $role = Role::findOrFail((int) $request->validated('role_id'));
        $assignment = $service->assign(
            $request->user(),
            $user,
            $role,
            $request->only(['institution_id', 'branch_id']),
            $request,
        );

        return ApiResponse::success($assignment, 'Role assigned.');
    }

    public function removeRole(Request $request, User $user, int $roleAssignment, RoleAssignmentService $service): JsonResponse
    {
        Gate::authorize('update', $user);
        $service->remove($request->user(), $user, $roleAssignment, $request);

        return ApiResponse::success(null, 'Role removed.');
    }

    public function index(Request $request, UserService $service): JsonResponse
    {
        Gate::authorize('viewAny', User::class);
        $users = $service->paginate(
            $request->user(),
            $request->only(['search', 'status', 'institution_id', 'branch_id', 'role_id']),
            (int) $request->integer('per_page', 15),
        );

        return ApiResponse::success(
            UserResource::collection($users->getCollection()),
            'Users retrieved.',
            [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        );
    }

    public function store(StoreUserRequest $request, UserService $service): JsonResponse
    {
        Gate::authorize('create', User::class);
        $user = $service->create($request->user(), $request->validated(), $request);

        return ApiResponse::success(new UserResource($user), 'User created.', status: 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        Gate::authorize('view', $user);
        $user->load(['institutions', 'branches', 'roles', 'staffProfile']);

        return ApiResponse::success(new UserResource($user), 'User retrieved.');
    }

    public function update(UpdateUserRequest $request, User $user, UserService $service): JsonResponse
    {
        Gate::authorize('update', $user);
        $updated = $service->update($request->user(), $user, $request->validated(), $request);

        return ApiResponse::success(new UserResource($updated), 'User updated.');
    }

    public function updateStatus(UpdateAccountStatusRequest $request, User $user, UserService $service): JsonResponse
    {
        Gate::authorize('updateStatus', $user);
        $updated = $service->updateStatus($request->user(), $user, (string) $request->validated('status'), $request);

        return ApiResponse::success(new UserResource($updated), 'Account status updated.');
    }
}
