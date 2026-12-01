<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UpdateProfileRequest;
use App\Http\Requests\Users\UploadAvatarRequest;
use App\Http\Resources\UserResource;
use App\Support\Api\ApiResponse;
use App\Support\User\UserProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(['institutions', 'branches', 'roles', 'staffProfile']);

        return ApiResponse::success(new UserResource($user), 'Profile retrieved.');
    }

    public function update(UpdateProfileRequest $request, UserProfileService $service): JsonResponse
    {
        $user = $service->update($request->user(), $request->validated(), $request);

        return ApiResponse::success(new UserResource($user), 'Profile updated.');
    }

    public function avatar(UploadAvatarRequest $request, UserProfileService $service): JsonResponse
    {
        $path = $service->uploadAvatar(
            $request->user(),
            $request->file('avatar'),
            $request,
        );

        return ApiResponse::success(['profile_image' => $path], 'Profile image updated.');
    }

    public function removeAvatar(Request $request, UserProfileService $service): JsonResponse
    {
        $service->removeAvatar($request->user(), $request);

        return ApiResponse::success(null, 'Profile image removed.');
    }
}
