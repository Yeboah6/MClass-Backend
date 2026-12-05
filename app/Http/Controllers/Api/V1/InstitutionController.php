<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institutions\StoreInstitutionRequest;
use App\Http\Requests\Institutions\UpdateInstitutionRequest;
use App\Http\Requests\Institutions\UpdateInstitutionStatusRequest;
use App\Http\Requests\Institutions\UploadInstitutionLogoRequest;
use App\Http\Resources\Api\V1\InstitutionResource;
use App\Models\Institution;
use App\Support\Api\ApiResponse;
use App\Services\Institutions\InstitutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InstitutionController extends Controller
{
    public function index(Request $request, InstitutionService $service): JsonResponse
    {
        Gate::authorize('viewAny', Institution::class);

        $institutions = $service->paginate(
            $request->user(),
            $request->only(['search', 'institution_type', 'status']),
            (int) $request->integer('per_page', 15),
        );

        return ApiResponse::success(
            InstitutionResource::collection($institutions->getCollection()),
            'Institutions retrieved.',
            [
                'current_page' => $institutions->currentPage(),
                'last_page' => $institutions->lastPage(),
                'per_page' => $institutions->perPage(),
                'total' => $institutions->total(),
            ],
        );
    }

    public function store(StoreInstitutionRequest $request, InstitutionService $service): JsonResponse
    {
        Gate::authorize('create', Institution::class);
        $institution = $service->create($request->user(), $request->validated(), $request);

        return ApiResponse::success(
            new InstitutionResource($institution),
            'Institution created.',
            status: 201,
        );
    }

    public function show(Institution $institution): JsonResponse
    {
        Gate::authorize('view', $institution);
        $institution->loadCount(['branches', 'staffProfiles', 'courses', 'courseEnrollments']);

        return ApiResponse::success(
            new InstitutionResource($institution),
            'Institution retrieved.',
        );
    }

    public function update(UpdateInstitutionRequest $request, Institution $institution, InstitutionService $service): JsonResponse
    {
        Gate::authorize('update', $institution);
        $updated = $service->update($request->user(), $institution, $request->validated(), $request);

        return ApiResponse::success(
            new InstitutionResource($updated),
            'Institution updated.',
        );
    }

    public function updateStatus(UpdateInstitutionStatusRequest $request, Institution $institution, InstitutionService $service): JsonResponse
    {
        Gate::authorize('updateStatus', $institution);
        $updated = $service->updateStatus(
            $request->user(),
            $institution,
            (string) $request->validated('status'),
            $request,
        );

        return ApiResponse::success(
            new InstitutionResource($updated),
            'Institution status updated.',
        );
    }

    public function branches(Institution $institution): JsonResponse
    {
        Gate::authorize('view', $institution);
        $branches = $institution->branches()
            ->latest('id')
            ->get(['id', 'institution_id', 'name', 'code', 'status', 'branch_type', 'city', 'region']);

        return ApiResponse::success($branches, 'Institution branches retrieved.');
    }

    public function logo(UploadInstitutionLogoRequest $request, Institution $institution, InstitutionService $service): JsonResponse
    {
        Gate::authorize('update', $institution);
        $updated = $service->uploadLogo(
            $request->user(),
            $institution,
            $request->file('logo'),
            $request,
        );

        return ApiResponse::success(
            new InstitutionResource($updated),
            'Institution logo updated.',
        );
    }

    public function removeLogo(Request $request, Institution $institution, InstitutionService $service): JsonResponse
    {
        Gate::authorize('update', $institution);
        $updated = $service->removeLogo($request->user(), $institution, $request);

        return ApiResponse::success(
            new InstitutionResource($updated),
            'Institution logo removed.',
        );
    }
}
