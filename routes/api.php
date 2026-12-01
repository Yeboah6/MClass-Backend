<?php

use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class);

    Route::get('/user', function (Request $request) {
        return $request->user();
    })->middleware('auth:sanctum');

    // Authentication domain
    // Institutions domain
    // Branches domain
    // Users and staff domain
    // Roles and permissions domain
    // Courses, modules, lessons, and learning materials domain
    // Enrollments and learning progress domain
    // Assessments domain
    // Certificates domain
    // Notifications and audit logs domain
});
