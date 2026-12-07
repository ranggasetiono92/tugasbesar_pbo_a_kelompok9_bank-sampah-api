<?php

use App\Http\Controllers\MemberController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WasteItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', static fn () => response()->json([
    'project' => 'Sistem Bank Sampah RESTful API (Tubes Praktikum PBO A)',
    'author' => 'Kelompok Mahasiswa PBO A',
    'version' => '1.1.0',
    'language' => 'PHP 8.4+ / Laravel 13',
    'storage' => 'SQLite atau MySQL',
    'features' => 'Full CRUD, transaksi, autentikasi Bearer Token, dan alias endpoint sesuai versi GitHub',
    'status' => 'ONLINE',
    'endpoints' => [
        'Publik (versi GitHub)' => [
            'GET|POST /api/members' => 'Daftar atau mendaftarkan nasabah',
            'GET|PUT|DELETE /api/members/{id}' => 'Melihat, mengubah, atau menghapus nasabah',
            'GET|POST /api/waste-items' => 'Daftar atau menambah jenis sampah aktif',
            'GET|PUT|DELETE /api/waste-items/{id}' => 'Melihat, mengubah, atau menghapus jenis sampah',
            'GET /api/waste-items/category/{category}' => 'Filter jenis sampah berdasarkan kategori',
            'GET /api/transactions' => 'Riwayat seluruh transaksi',
            'GET /api/transactions/member/{id}' => 'Riwayat transaksi per nasabah',
            'POST /api/transactions/deposit' => 'Mencatat setoran sampah',
            'POST /api/transactions/withdraw' => 'Memproses penarikan saldo',
            'POST /api/transactions/simulate-pricing' => 'Simulasi kalkulasi harga',
        ],
        'User' => [
            'POST /api/user/register' => 'Membuat akun user untuk email nasabah yang terdaftar',
            'POST /api/user/login' => 'Login hanya melalui tabel users',
            'GET /api/user/me' => 'Melihat profil dan data nasabah milik sendiri',
            'GET /api/user/transactions' => 'Melihat riwayat transaksi milik sendiri',
            'GET|POST /api/user/setoran' => 'Melihat riwayat atau mencatat setoran milik sendiri',
            'GET|POST /api/user/penarikan' => 'Melihat atau mengajukan penarikan saldo',
        ],
        'Admin' => [
            'POST /api/admin/register' => 'Membuat admin pertama di environment local sebelum akun admin tersedia',
            'POST /api/admin/login' => 'Login hanya melalui tabel admins',
            'GET /api/admin/me' => 'Melihat profil admin',
            'GET|POST /api/admin/nasabah' => 'Daftar atau mendaftarkan nasabah',
            'GET|PUT|DELETE /api/admin/nasabah/{id}' => 'Melihat, mengubah, atau menghapus nasabah',
            'GET /api/admin/nasabah/{id}/setoran' => 'Riwayat setoran nasabah',
            'GET /api/admin/setoran' => 'Seluruh setoran',
            'GET /api/admin/penarikan' => 'Daftar permintaan penarikan',
            'PUT /api/admin/penarikan/{id}/status' => 'Menyetujui atau menolak penarikan',
            'GET|POST /api/admin/jenis-sampah' => 'Daftar atau menambah jenis sampah',
            'PUT|DELETE /api/admin/jenis-sampah/{id}' => 'Mengubah atau menghapus jenis sampah',
            'GET /api/admin/members' => 'Mengelola data nasabah',
            'GET /api/admin/waste-items' => 'Mengelola katalog sampah',
            'GET /api/admin/transactions' => 'Melihat dan mengelola transaksi',
        ],
    ],
], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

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

require __DIR__ . '/api/user.php';
require __DIR__ . '/api/admin.php';
