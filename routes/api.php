<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PesananController;
use App\Http\Middleware\KhususPelanggan;
use App\Http\Middleware\PasswordSudahDiganti;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Sudah login sebagai pelanggan (boleh walau masih wajib ganti password)
Route::middleware(['auth:sanctum', KhususPelanggan::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/ganti-password', [AuthController::class, 'gantiPassword']);

    // Hanya setelah password sementara diganti
    Route::middleware(PasswordSudahDiganti::class)->group(function () {
        Route::get('/menu', [MenuController::class, 'index']);
        Route::get('/pesanan', [PesananController::class, 'index']);
        Route::post('/pesanan', [PesananController::class, 'store']);
        Route::get('/pesanan/{id}', [PesananController::class, 'show']);
    });
});