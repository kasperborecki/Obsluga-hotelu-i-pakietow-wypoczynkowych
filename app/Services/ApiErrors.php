<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;

class ApiErrors
{
    public static function respond(string $error, string $message, int $status): JsonResponse
    {
        return response()->json([
            'error' => $error,
            'message' => $message,
        ], $status);
    }
}
