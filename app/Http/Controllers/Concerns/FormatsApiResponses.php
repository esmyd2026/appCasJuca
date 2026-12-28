<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;

trait FormatsApiResponses
{
    protected function successResponse(mixed $data = null, string $message = '', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
