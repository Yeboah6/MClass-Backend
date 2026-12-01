<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Permissions\StorePermissionRequest;
use App\Http\Resources\Permissions\PermissionResource;
use App\Models\Permission;
use App\Support\Api\ApiResponse;
use App\Support\Authorization\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PermissionController extends Controller
{
    public function index(Request $request, PermissionService $service): JsonResponse
    {
        Gate::authorize('viewAny', Permission::class);
        $permissions = $service->paginate((int) $request->integer('per_page', 15));

        return ApiResponse::success(
            PermissionResource::collection($permissions->getCollection()),
            'Permissions retrieved.',
            ['current_page' => $permissions->currentPage(), 'last_page' => $permissions->lastPage(), 'per_page' => $permissions->perPage(), 'total' => $permissions->total()],
        );
    }

    public function store(StorePermissionRequest $request, PermissionService $service): JsonResponse
    {
        Gate::authorize('viewAny', Permission::class);
        $permission = $service->create($request->user(), $request->validated(), $request);

        return ApiResponse::success(new PermissionResource($permission), 'Permission created.', status: 201);
    }

    public function show(Permission $permission): JsonResponse
    {
        Gate::authorize('view', $permission);

        return ApiResponse::success(new PermissionResource($permission), 'Permission retrieved.');
    }
}
