<?php

namespace App\Support\Api;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'Operation completed successfully.',
        mixed $meta = null,
        int $status = 200,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        ], $status);
    }

    public static function error(
        string $message,
        int $status = 400,
        mixed $data = null,
        mixed $errors = null,
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        } else {
            $payload['data'] = $data;
        }

        return response()->json($payload, $status);
    }

    public static function validation(
        mixed $errors,
        string $message = 'The supplied data is invalid.',
    ): JsonResponse {
        return static::error($message, 422, errors: $errors);
    }
}
