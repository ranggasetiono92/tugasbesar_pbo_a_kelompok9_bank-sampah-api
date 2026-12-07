<?php

namespace App\Http\Middleware;

use App\Storage\DatabaseManager;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $authorization = $request->header('Authorization', '');

        if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $authorization, $matches)) {
            return $this->unauthorized();
        }

        $tokenHash = hash('sha256', $matches[1]);
        $database = DatabaseManager::getConnection();
        $statement = $database->prepare(
            'SELECT account_id, account_type
             FROM api_tokens
             WHERE token_hash = ? AND expires_at > ?'
        );
        $statement->execute([$tokenHash, date('Y-m-d H:i:s')]);
        $tokenData = $statement->fetch();

        if ($tokenData === false || !in_array($tokenData['account_type'], ['user', 'admin'], true)) {
            return $this->unauthorized();
        }

        $table = $tokenData['account_type'] === 'user' ? 'users' : 'admins';
        $accountQuery = $database->prepare(
            "SELECT id, name, email" . ($table === 'users' ? ', member_id' : '') . " FROM {$table} WHERE id = ?"
        );
        $accountQuery->execute([$tokenData['account_id']]);
        $account = $accountQuery->fetch();

        if ($account === false) {
            return $this->unauthorized();
        }

        $request->attributes->set('api_account', $account);
        $request->attributes->set('api_account_type', $tokenData['account_type']);
        $request->attributes->set('api_token_hash', $tokenHash);

        return $next($request);
    }

    private function unauthorized(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Token tidak ada, tidak valid, atau sudah kedaluwarsa.',
            'timestamp' => date('c'),
            'error' => null,
        ], 401);
    }
}
