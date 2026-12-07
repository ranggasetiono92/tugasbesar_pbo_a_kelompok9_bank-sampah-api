<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    protected function jsonResponse(
        mixed $data = null,
        string $message = 'Sukses',
        int $status = 200,
        bool $success = true
    ): JsonResponse {
        return response()->json([
            'success' => $success,
            'message' => $message,
            'timestamp' => date('c'),
            'data' => $data,
        ], $status, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    protected function jsonError(string $message, int $status = 400, mixed $errorDetails = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'timestamp' => date('c'),
            'error' => $errorDetails,
        ], $status, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
