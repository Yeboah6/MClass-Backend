<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            $databaseAvailable = true;
        } catch (Throwable) {
            $databaseAvailable = false;
        }

        $data = [
            'status' => $databaseAvailable ? 'healthy' : 'degraded',
            'api_version' => 'v1',
            'database' => $databaseAvailable ? 'connected' : 'unavailable',
        ];

        if (app()->environment('local', 'testing')) {
            $data['environment'] = app()->environment();
        }

        if (! $databaseAvailable) {
            return ApiResponse::error(
                'The system is currently degraded.',
                503,
                data: $data,
            );
        }

        return ApiResponse::success(
            $data,
            'The system is operational.',
        );
    }
}
