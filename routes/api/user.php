<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('user')->middleware('throttle:10,1')->group(function (): void {
    Route::post('/register', [AuthController::class, 'registerUser']);
    Route::post('/login', [AuthController::class, 'loginUser']);
});

Route::middleware(['require.auth', 'require.user'])->prefix('user')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [UserController::class, 'profile']);
    Route::get('/transactions', [UserController::class, 'transactions']);
    Route::get('/setoran', [UserController::class, 'deposits']);
    Route::post('/setoran', [UserController::class, 'deposit']);
    Route::get('/penarikan', [UserController::class, 'withdrawals']);
    Route::post('/penarikan', [UserController::class, 'requestWithdrawal']);
});
