<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->attributes->get('api_account_type') !== 'user') {
            return response()->json([
                'success' => false,
                'message' => 'Akses hanya tersedia untuk user.',
                'timestamp' => date('c'),
                'error' => null,
            ], 403);
        }

        return $next($request);
    }
}
