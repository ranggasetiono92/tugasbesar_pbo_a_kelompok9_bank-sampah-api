<?php

namespace App\Http\Controllers;

use App\Storage\DatabaseManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function registerAdmin(Request $request): JsonResponse
    {
        if (!app()->environment('local')) {
            return $this->jsonError('Pendaftaran admin pertama hanya tersedia di environment local.', 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return $this->jsonError('Data pendaftaran admin tidak valid.', 422, $validator->errors());
        }

        $database = DatabaseManager::getConnection();
        $existingAdmin = $database->query('SELECT id FROM admins LIMIT 1')->fetch();
        if ($existingAdmin !== false) {
            return $this->jsonError('Admin pertama sudah dibuat. Pendaftaran admin telah ditutup.', 409);
        }

        $createAdmin = $database->prepare(
            'INSERT INTO admins (name, email, password, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?)'
        );
        $now = date('Y-m-d H:i:s');
        $createAdmin->execute([
            $request->input('name'),
            $request->input('email'),
            password_hash($request->input('password'), PASSWORD_DEFAULT),
            $now,
            $now,
        ]);

        return $this->jsonResponse([
            'id' => (int) $database->lastInsertId(),
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'account_type' => 'admin',
        ], 'Admin pertama berhasil dibuat. Silakan login.', 201);
    }

    public function registerUser(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return $this->jsonError('Data registrasi tidak valid.', 422, $validator->errors());
        }

        $database = DatabaseManager::getConnection();
        $memberQuery = $database->prepare('SELECT id, name, email FROM members WHERE email = ?');
        $memberQuery->execute([$request->input('email')]);
        $member = $memberQuery->fetch();

        if ($member === false) {
            return $this->jsonError('Email harus terdaftar sebagai nasabah sebelum membuat akun.', 422);
        }

        $existingUser = $database->prepare('SELECT id FROM users WHERE email = ?');
        $existingUser->execute([$request->input('email')]);
        if ($existingUser->fetch() !== false) {
            return $this->jsonError('Akun user dengan email tersebut sudah terdaftar.', 409);
        }

        $createUser = $database->prepare(
            'INSERT INTO users (name, email, password, member_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $now = date('Y-m-d H:i:s');
        $createUser->execute([
            $member['name'],
            $member['email'],
            password_hash($request->input('password'), PASSWORD_DEFAULT),
            $member['id'],
            $now,
            $now,
        ]);

        return $this->jsonResponse([
            'id' => (int) $database->lastInsertId(),
            'name' => $member['name'],
            'email' => $member['email'],
            'account_type' => 'user',
        ], 'Akun user berhasil dibuat.', 201);
    }

    public function loginUser(Request $request): JsonResponse
    {
        return $this->login($request, 'users', 'user');
    }

    public function loginAdmin(Request $request): JsonResponse
    {
        return $this->login($request, 'admins', 'admin');
    }

    public function logout(Request $request): JsonResponse
    {
        $statement = DatabaseManager::getConnection()->prepare(
            'DELETE FROM api_tokens WHERE token_hash = ? AND account_type = ?'
        );
        $statement->execute([
            $request->attributes->get('api_token_hash'),
            $request->attributes->get('api_account_type'),
        ]);

        return $this->jsonResponse(null, 'Logout berhasil.');
    }

    private function login(Request $request, string $table, string $accountType): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->jsonError('Email atau password tidak valid.', 422, $validator->errors());
        }

        $database = DatabaseManager::getConnection();
        $statement = $database->prepare(
            "SELECT id, name, email, password FROM {$table} WHERE email = ?"
        );
        $statement->execute([$request->input('email')]);
        $account = $statement->fetch();

        if ($account === false || !password_verify($request->input('password'), $account['password'])) {
            return $this->jsonError('Email atau password salah.', 401);
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30);
        $createToken = $database->prepare(
            'INSERT INTO api_tokens (account_id, account_type, token_hash, expires_at, created_at)
             VALUES (?, ?, ?, ?, ?)'
        );
        $createToken->execute([
            $account['id'],
            $accountType,
            hash('sha256', $token),
            $expiresAt,
            date('Y-m-d H:i:s'),
        ]);

        return $this->jsonResponse([
            'token_type' => 'Bearer',
            'access_token' => $token,
            'expires_at' => $expiresAt,
            'account' => [
                'id' => (int) $account['id'],
                'name' => $account['name'],
                'email' => $account['email'],
                'account_type' => $accountType,
            ],
        ], 'Login berhasil.');
    }
}
