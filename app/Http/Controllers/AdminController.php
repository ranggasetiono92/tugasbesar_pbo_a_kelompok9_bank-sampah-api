<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('api_account');

        return $this->jsonResponse([
            'id' => (int) $admin['id'],
            'name' => $admin['name'],
            'email' => $admin['email'],
            'account_type' => $request->attributes->get('api_account_type'),
        ], 'Profil admin berhasil diambil.');
    }
}
