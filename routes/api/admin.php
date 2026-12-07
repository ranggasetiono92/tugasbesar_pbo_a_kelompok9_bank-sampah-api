<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WasteItemController;
use Illuminate\Support\Facades\Route;

Route::post('/admin/register', [AuthController::class, 'registerAdmin'])
    ->middleware('throttle:10,1');

Route::post('/admin/login', [AuthController::class, 'loginAdmin'])
    ->middleware('throttle:10,1');

Route::middleware(['require.auth', 'require.admin'])->prefix('admin')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AdminController::class, 'profile']);

    Route::get('/nasabah', [MemberController::class, 'index']);
    Route::post('/nasabah', [MemberController::class, 'store']);
    Route::get('/nasabah/{id}/setoran', [TransactionController::class, 'depositsByMember'])->whereNumber('id');
    Route::get('/nasabah/{id}', [MemberController::class, 'show'])->whereNumber('id');
    Route::put('/nasabah/{id}', [MemberController::class, 'update'])->whereNumber('id');
    Route::delete('/nasabah/{id}', [MemberController::class, 'destroy'])->whereNumber('id');

    Route::get('/setoran', [TransactionController::class, 'deposits']);
    Route::get('/penarikan', [TransactionController::class, 'withdrawals']);
    Route::put('/penarikan/{id}/status', [TransactionController::class, 'updateWithdrawalStatus'])
        ->whereNumber('id');

    Route::get('/jenis-sampah', [WasteItemController::class, 'index']);
    Route::post('/jenis-sampah', [WasteItemController::class, 'store']);
    Route::put('/jenis-sampah/{id}', [WasteItemController::class, 'update'])->whereNumber('id');
    Route::delete('/jenis-sampah/{id}', [WasteItemController::class, 'destroy'])->whereNumber('id');

    Route::get('/members', [MemberController::class, 'index']);
    Route::post('/members', [MemberController::class, 'store']);
    Route::get('/members/{id}', [MemberController::class, 'show'])->whereNumber('id');
    Route::put('/members/{id}', [MemberController::class, 'update'])->whereNumber('id');
    Route::delete('/members/{id}', [MemberController::class, 'destroy'])->whereNumber('id');

    Route::get('/waste-items', [WasteItemController::class, 'index']);
    Route::post('/waste-items', [WasteItemController::class, 'store']);
    Route::get('/waste-items/category/{category}', [WasteItemController::class, 'byCategory']);
    Route::get('/waste-items/{id}', [WasteItemController::class, 'show'])->whereNumber('id');
    Route::put('/waste-items/{id}', [WasteItemController::class, 'update'])->whereNumber('id');
    Route::delete('/waste-items/{id}', [WasteItemController::class, 'destroy'])->whereNumber('id');

    Route::post('/transactions/deposit', [TransactionController::class, 'deposit']);
    Route::post('/transactions/withdraw', [TransactionController::class, 'withdraw']);
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transactions/member/{memberId}', [TransactionController::class, 'history'])->whereNumber('memberId');
    Route::post('/transactions/simulate-pricing', [TransactionController::class, 'simulatePricing']);
});
