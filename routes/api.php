<?php

use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CatalogApiController;
use App\Http\Controllers\Api\V1\PosStockApiController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public health & POS auth endpoints
    Route::get('/health', function () {
        $dbOk = true;
        try {
            DB::connection()->getPdo();
        } catch (\Throwable) {
            $dbOk = false;
        }

        return response()->json([
            'success' => $dbOk,
            'service' => 'Half Kopi WMS API',
            'version' => 'v1',
            'database' => $dbOk ? 'connected' : 'error',
            'timestamp' => now()->toISOString(),
        ], $dbOk ? 200 : 503);
    });

    Route::post('/auth/login', [AuthApiController::class, 'login']);

    // Authenticated POS & Warehouse API endpoints (Bearer token)
    Route::middleware('api.auth')->group(function () {
        Route::get('/auth/me', [AuthApiController::class, 'me']);
        Route::post('/auth/logout', [AuthApiController::class, 'logout']);

        Route::get('/locations', [CatalogApiController::class, 'locations']);
        Route::get('/categories', [CatalogApiController::class, 'categories']);
        Route::get('/items', [CatalogApiController::class, 'items']);
        Route::get('/items/{item}', [CatalogApiController::class, 'showItem']);

        Route::post('/pos/deduct', [PosStockApiController::class, 'deduct']);
        Route::post('/stock-in', [PosStockApiController::class, 'stockIn']);
        Route::get('/transactions', [PosStockApiController::class, 'transactions']);
        Route::get('/transactions/{transaction}', [PosStockApiController::class, 'showTransaction']);
    });
});
