<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institutions\ManageInstitutionMemberRequest;
use App\Models\Institution;
use App\Models\User;
use App\Services\Institutions\InstitutionMembershipService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InstitutionMembershipController extends Controller
{
    public function index(Request $request, Institution $institution, InstitutionMembershipService $service): JsonResponse
    {
        Gate::authorize('viewMembers', $institution);

        $members = $service->paginate(
            $institution,
            (int) $request->integer('per_page', 15),
        );

        $data = $members->getCollection()->map(fn (User $user) => [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'employee_number' => $user->pivot->employee_number,
            'membership_status' => $user->pivot->membership_status,
            'joined_at' => $user->pivot->joined_at,
        ]);

        return ApiResponse::success(
            $data,
            'Institution members retrieved.',
            [
                'current_page' => $members->currentPage(),
                'last_page' => $members->lastPage(),
                'per_page' => $members->perPage(),
                'total' => $members->total(),
            ],
        );
    }

    public function store(ManageInstitutionMemberRequest $request, Institution $institution, InstitutionMembershipService $service): JsonResponse
    {
        Gate::authorize('manageMembers', $institution);
        $user = $service->add($request->user(), $institution, $request->validated(), $request);

        return ApiResponse::success([
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
        ], 'Institution membership added.', status: 201);
    }

    public function update(ManageInstitutionMemberRequest $request, Institution $institution, User $user, InstitutionMembershipService $service): JsonResponse
    {
        Gate::authorize('manageMembers', $institution);
        $updated = $service->update($request->user(), $institution, $user, $request->validated(), $request);

        $membership = $institution->users()->whereKey($updated->getKey())->first();

        return ApiResponse::success([
            'id' => $updated->getKey(),
            'name' => $updated->name,
            'email' => $updated->email,
            'employee_number' => $membership?->pivot->employee_number,
            'membership_status' => $membership?->pivot->membership_status,
            'joined_at' => $membership?->pivot->joined_at,
        ], 'Institution membership updated.');
    }

    public function destroy(Request $request, Institution $institution, User $user, InstitutionMembershipService $service): JsonResponse
    {
        Gate::authorize('manageMembers', $institution);
        $service->remove($request->user(), $institution, $user, $request);

        return ApiResponse::success(null, 'Institution membership removed.');
    }
}
