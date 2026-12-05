<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreStaffProfileRequest;
use App\Http\Requests\Staff\UpdateStaffProfileRequest;
use App\Http\Requests\Staff\UpdateStaffStatusRequest;
use App\Http\Resources\StaffProfileResource;
use App\Models\StaffProfile;
use App\Services\Staff\StaffProfileService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StaffProfileController extends Controller
{
    public function index(Request $request, StaffProfileService $service): JsonResponse
    {
        Gate::authorize('viewAny', StaffProfile::class);

        $staff = $service->paginate(
            $request->user(),
            $request->only([
                'search', 'institution_id', 'branch_id', 'department',
                'job_title', 'employment_type', 'employment_status', 'sort',
            ]),
            (int) $request->integer('per_page', 15),
        );

        return ApiResponse::success(
            StaffProfileResource::collection($staff->getCollection()),
            'Staff profiles retrieved.',
            [
                'current_page' => $staff->currentPage(),
                'last_page' => $staff->lastPage(),
                'per_page' => $staff->perPage(),
                'total' => $staff->total(),
            ],
        );
    }

    public function store(StoreStaffProfileRequest $request, StaffProfileService $service): JsonResponse
    {
        Gate::authorize('create', StaffProfile::class);
        $staff = $service->create($request->user(), $request->validated(), $request);

        return ApiResponse::success(
            new StaffProfileResource($staff),
            'Staff profile created.',
            status: 201,
        );
    }

    public function show(StaffProfile $staff): JsonResponse
    {
        Gate::authorize('view', $staff);
        $staff->load(['user', 'institution', 'branch']);

        return ApiResponse::success(
            new StaffProfileResource($staff),
            'Staff profile retrieved.',
        );
    }

    public function update(UpdateStaffProfileRequest $request, StaffProfile $staff, StaffProfileService $service): JsonResponse
    {
        Gate::authorize('update', $staff);
        $updated = $service->update($request->user(), $staff, $request->validated(), $request);

        return ApiResponse::success(
            new StaffProfileResource($updated),
            'Staff profile updated.',
        );
    }

    public function updateStatus(UpdateStaffStatusRequest $request, StaffProfile $staff, StaffProfileService $service): JsonResponse
    {
        Gate::authorize('updateStatus', $staff);
        $updated = $service->updateStatus(
            $request->user(),
            $staff,
            (string) $request->validated('employment_status'),
            $request,
        );

        return ApiResponse::success(
            new StaffProfileResource($updated),
            'Staff employment status updated.',
        );
    }

    public function memberships(StaffProfile $staff): JsonResponse
    {
        Gate::authorize('view', $staff);
        $user = $staff->user()->with(['institutions', 'branches', 'roles'])->firstOrFail();

        return ApiResponse::success([
            'institutions' => $user->institutions->map(fn ($institution) => [
                'id' => $institution->getKey(),
                'name' => $institution->name,
                'membership_status' => $institution->pivot->membership_status,
            ]),
            'branches' => $user->branches->map(fn ($branch) => [
                'id' => $branch->getKey(),
                'name' => $branch->name,
                'institution_id' => $branch->institution_id,
                'assignment_status' => $branch->pivot->assignment_status,
            ]),
        ], 'Staff memberships retrieved.');
    }
}
