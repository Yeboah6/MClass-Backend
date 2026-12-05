<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\InstitutionController;
use App\Http\Controllers\Api\V1\InstitutionMembershipController;
use App\Http\Controllers\Api\V1\BranchController;
use App\Http\Controllers\Api\V1\BranchMembershipController;
use App\Http\Controllers\Api\V1\StaffProfileController;
use App\Http\Controllers\Api\V1\StaffTransferController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class);

    Route::get('/user', function (Request $request) {
        return $request->user();
    })->middleware('auth:sanctum');

    // Authentication domain
    Route::middleware(StartSession::class)->group(function (): void {
        Route::post('/auth/login', [AuthController::class, 'login']);
        Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
        Route::put('/auth/change-password', [AuthController::class, 'changePassword'])->middleware('auth:sanctum');
        Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
        Route::get('/auth/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
            ->middleware(['auth:sanctum', 'signed'])
            ->name('verification.verify');
        Route::post('/auth/email/resend', [AuthController::class, 'resendVerification'])
            ->middleware('auth:sanctum');
        Route::get('/auth/institutions', [AuthController::class, 'institutions'])->middleware('auth:sanctum');
        Route::get('/auth/branches', [AuthController::class, 'branches'])->middleware('auth:sanctum');
        Route::put('/auth/context', [AuthController::class, 'setContext'])->middleware('auth:sanctum');
        Route::get('/auth/me', [AuthController::class, 'me'])->middleware('auth:sanctum');
        Route::get('/auth/status', [AuthController::class, 'status']);
    });

    Route::middleware(['auth:sanctum', StartSession::class])->group(function (): void {
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::post('/profile/avatar', [ProfileController::class, 'avatar']);
        Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar']);

        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus']);
        Route::get('/users/{user}/roles', [UserController::class, 'roles']);
        Route::post('/users/{user}/roles', [UserController::class, 'assignRole']);
        Route::delete('/users/{user}/roles/{roleAssignment}', [UserController::class, 'removeRole']);
        Route::get('/users/{user}/permissions', [UserController::class, 'permissions']);

        Route::get('/roles', [RoleController::class, 'index']);
        Route::post('/roles', [RoleController::class, 'store']);
        Route::get('/roles/{role}', [RoleController::class, 'show']);
        Route::put('/roles/{role}', [RoleController::class, 'update']);
        Route::delete('/roles/{role}', [RoleController::class, 'destroy']);
        Route::put('/roles/{role}/permissions', [RoleController::class, 'permissions']);

        Route::get('/permissions', [PermissionController::class, 'index']);
        Route::post('/permissions', [PermissionController::class, 'store']);
        Route::get('/permissions/{permission}', [PermissionController::class, 'show']);
    });
    // Institutions domain
    Route::middleware(['auth:sanctum', StartSession::class])->group(function (): void {
        Route::get('/institutions', [InstitutionController::class, 'index']);
        Route::post('/institutions', [InstitutionController::class, 'store']);
        Route::get('/institutions/{institution}', [InstitutionController::class, 'show']);
        Route::put('/institutions/{institution}', [InstitutionController::class, 'update']);
        Route::patch('/institutions/{institution}/status', [InstitutionController::class, 'updateStatus']);
        Route::get('/institutions/{institution}/branches', [InstitutionController::class, 'branches']);
        Route::post('/institutions/{institution}/logo', [InstitutionController::class, 'logo']);
        Route::delete('/institutions/{institution}/logo', [InstitutionController::class, 'removeLogo']);
        Route::get('/institutions/{institution}/members', [InstitutionMembershipController::class, 'index']);
        Route::post('/institutions/{institution}/members', [InstitutionMembershipController::class, 'store']);
        Route::put('/institutions/{institution}/members/{user}', [InstitutionMembershipController::class, 'update']);
        Route::delete('/institutions/{institution}/members/{user}', [InstitutionMembershipController::class, 'destroy']);

    // Branches domain
        Route::get('/branches', [BranchController::class, 'index']);
        Route::post('/branches', [BranchController::class, 'store']);
        Route::get('/branches/{branch}', [BranchController::class, 'show']);
        Route::put('/branches/{branch}', [BranchController::class, 'update']);
        Route::patch('/branches/{branch}/status', [BranchController::class, 'updateStatus']);
        Route::get('/branches/{branch}/staff', [BranchController::class, 'staff']);
        Route::get('/branches/{branch}/members', [BranchMembershipController::class, 'index']);
        Route::post('/branches/{branch}/members', [BranchMembershipController::class, 'store']);
        Route::delete('/branches/{branch}/members/{user}', [BranchMembershipController::class, 'destroy']);
        Route::get('/staff', [StaffProfileController::class, 'index']);
        Route::post('/staff', [StaffProfileController::class, 'store']);
        Route::get('/staff/{staff}', [StaffProfileController::class, 'show']);
        Route::put('/staff/{staff}', [StaffProfileController::class, 'update']);
        Route::patch('/staff/{staff}/status', [StaffProfileController::class, 'updateStatus']);
        Route::get('/staff/{staff}/memberships', [StaffProfileController::class, 'memberships']);
        Route::post('/staff/{staff}/transfers', [StaffTransferController::class, 'store']);
    });
    // Users and staff domain
    // Roles and permissions domain
    // Courses, modules, lessons, and learning materials domain
    // Enrollments and learning progress domain
    // Assessments domain
    // Certificates domain
    // Notifications and audit logs domain
});
