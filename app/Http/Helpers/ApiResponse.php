<?php 

// app/Http/Helpers/ApiResponse.php
namespace App\Http\Helpers;

use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ApiResponse
{
    public static function success($data = null, string $message = 'Success', int $status = 200): JsonResponse
    {
        $response = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        return response()->json($response, $status);
    }

    public static function error(string $message = 'Error', $errors = null, int $status = 400): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $status);
    }

    public static function validation(ValidationException $exception): JsonResponse
    {
        return self::error(
            'Validation failed',
            $exception->errors(),
            422
        );
    }

    public static function paginated($resource, array $meta = []): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $resource->items(),
            'meta' => array_merge([
                'current_page' => $resource->currentPage(),
                'last_page' => $resource->lastPage(),
                'per_page' => $resource->perPage(),
                'total' => $resource->total(),
                'from' => $resource->firstItem(),
                'to' => $resource->lastItem()
            ], $meta)
        ]);
    }
}