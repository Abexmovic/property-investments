<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InvestmentController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

// Authentication routes (rate-limited)
Route::prefix('auth')->middleware('throttle:auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Payment provider webhook (public, verified via HMAC-SHA512 signature & rate-limited)
Route::post('/webhooks/payment', [PaymentController::class, 'webhook'])
    ->middleware('throttle:webhook');

// Authenticated API routes
Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    // Properties (readable by any authenticated user)
    Route::get('/properties', [PropertyController::class, 'index']);
    Route::get('/properties/{property}', [PropertyController::class, 'show']);

    // Admin-only Property Management
    Route::middleware('admin')->group(function () {
        Route::post('/properties', [PropertyController::class, 'store']);
        Route::put('/properties/{property}', [PropertyController::class, 'update']);
        Route::patch('/properties/{property}', [PropertyController::class, 'update']);
        Route::delete('/properties/{property}', [PropertyController::class, 'destroy']);
    });

    // Wallet, Ledger & Deposits
    Route::get('/wallet', [WalletController::class, 'show']);
    Route::get('/wallets/{wallet}', [WalletController::class, 'showWallet']);
    Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
    Route::post('/wallet/deposit', [PaymentController::class, 'initiateDeposit']);
    Route::post('/wallet/demo-confirm', [PaymentController::class, 'simulateDemoWebhook']);

    // Investments
    Route::get('/investments', [InvestmentController::class, 'index']);
    Route::get('/investments/{investment}', [InvestmentController::class, 'show']);
    Route::post('/investments', [InvestmentController::class, 'store']);
});
