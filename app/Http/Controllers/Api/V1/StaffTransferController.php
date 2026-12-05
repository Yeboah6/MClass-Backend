<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\TransferStaffRequest;
use App\Http\Resources\StaffProfileResource;
use App\Models\StaffProfile;
use App\Services\Staff\StaffTransferService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class StaffTransferController extends Controller
{
    public function store(
        TransferStaffRequest $request,
        StaffProfile $staff,
        StaffTransferService $service,
    ): JsonResponse {
        Gate::authorize('transfer', $staff);
        $transferred = $service->transfer(
            $request->user(),
            $staff,
            (int) $request->validated('destination_branch_id'),
            $request->validated('reason'),
            $request,
        );

        return ApiResponse::success(
            new StaffProfileResource($transferred),
            'Staff member transferred.',
        );
    }
}
