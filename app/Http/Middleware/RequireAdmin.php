<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->attributes->get('api_account_type') !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Akses hanya tersedia untuk admin.',
                'timestamp' => date('c'),
                'error' => null,
            ], 403);
        }

        return $next($request);
    }
}
