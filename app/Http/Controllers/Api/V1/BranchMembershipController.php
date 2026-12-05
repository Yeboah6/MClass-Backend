<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branches\ManageBranchMemberRequest;
use App\Models\Branch;
use App\Models\User;
use App\Services\Branches\BranchMembershipService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BranchMembershipController extends Controller
{
    public function index(Request $request, Branch $branch, BranchMembershipService $service): JsonResponse
    {
        Gate::authorize('viewMembers', $branch);

        $members = $service->paginate(
            $branch,
            (int) $request->integer('per_page', 15),
        );

        $data = $members->getCollection()->map(fn (User $user) => [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'assignment_status' => $user->pivot->assignment_status,
            'assigned_at' => $user->pivot->assigned_at,
        ]);

        return ApiResponse::success(
            $data,
            'Branch members retrieved.',
            [
                'current_page' => $members->currentPage(),
                'last_page' => $members->lastPage(),
                'per_page' => $members->perPage(),
                'total' => $members->total(),
            ],
        );
    }

    public function store(ManageBranchMemberRequest $request, Branch $branch, BranchMembershipService $service): JsonResponse
    {
        Gate::authorize('manageMembers', $branch);
        $user = $service->add($request->user(), $branch, $request->validated(), $request);

        return ApiResponse::success([
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
        ], 'Branch membership assigned.', status: 201);
    }

    public function destroy(Request $request, Branch $branch, User $user, BranchMembershipService $service): JsonResponse
    {
        Gate::authorize('manageMembers', $branch);
        $service->remove($request->user(), $branch, $user, $request);

        return ApiResponse::success(null, 'Branch membership removed.');
    }
}
