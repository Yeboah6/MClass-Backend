<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branches\StoreBranchRequest;
use App\Http\Requests\Branches\UpdateBranchRequest;
use App\Http\Requests\Branches\UpdateBranchStatusRequest;
use App\Http\Resources\Api\V1\BranchResource;
use App\Http\Resources\StaffProfileResource;
use App\Models\Branch;
use App\Models\Institution;
use App\Services\Branches\BranchService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BranchController extends Controller
{
    public function index(Request $request, BranchService $service): JsonResponse
    {
        Gate::authorize('viewAny', Branch::class);

        $branches = $service->paginate(
            $request->user(),
            $request->only(['search', 'institution_id', 'status']),
            (int) $request->integer('per_page', 15),
        );

        return ApiResponse::success(
            BranchResource::collection($branches->getCollection()),
            'Branches retrieved.',
            [
                'current_page' => $branches->currentPage(),
                'last_page' => $branches->lastPage(),
                'per_page' => $branches->perPage(),
                'total' => $branches->total(),
            ],
        );
    }

    public function store(StoreBranchRequest $request, BranchService $service): JsonResponse
    {
        $institution = Institution::findOrFail((int) $request->validated('institution_id'));
        Gate::authorize('create', [Branch::class, $institution]);
        $branch = $service->create($request->user(), $request->validated(), $request);

        return ApiResponse::success(
            new BranchResource($branch),
            'Branch created.',
            status: 201,
        );
    }

    public function show(Branch $branch): JsonResponse
    {
        Gate::authorize('view', $branch);
        $branch->load(['institution'])->loadCount(['staffProfiles', 'users']);

        return ApiResponse::success(
            new BranchResource($branch),
            'Branch retrieved.',
        );
    }

    public function update(UpdateBranchRequest $request, Branch $branch, BranchService $service): JsonResponse
    {
        Gate::authorize('update', $branch);
        $updated = $service->update($request->user(), $branch, $request->validated(), $request);

        return ApiResponse::success(
            new BranchResource($updated),
            'Branch updated.',
        );
    }

    public function updateStatus(UpdateBranchStatusRequest $request, Branch $branch, BranchService $service): JsonResponse
    {
        Gate::authorize('updateStatus', $branch);
        $updated = $service->updateStatus(
            $request->user(),
            $branch,
            (string) $request->validated('status'),
            $request,
        );

        return ApiResponse::success(
            new BranchResource($updated),
            'Branch status updated.',
        );
    }

    public function staff(Request $request, Branch $branch): JsonResponse
    {
        Gate::authorize('view', $branch);

        $staff = $branch->staffProfiles()
            ->with(['user', 'institution', 'branch'])
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 15));

        return ApiResponse::success(
            StaffProfileResource::collection($staff->getCollection()),
            'Branch staff retrieved.',
            [
                'current_page' => $staff->currentPage(),
                'last_page' => $staff->lastPage(),
                'per_page' => $staff->perPage(),
                'total' => $staff->total(),
            ],
        );
    }
}
