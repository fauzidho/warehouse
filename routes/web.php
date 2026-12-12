<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FirebaseController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PosMenuController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return redirect()->route('login');
    });
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Logout Route (Mendukung POST dari sidebar dan GET jika URL diakses langsung di browser)
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    // WMS Routes (Blocked for kasir)
    Route::middleware('role:admin_utama,admin,admin_gudang,admin_outlet,pegawai')->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Stock In (Penerimaan Bahan)
        Route::resource('stock-in', StockInController::class)->only(['index', 'create', 'store', 'show']);

        // Stock Out (Pemakaian Bar / Dapur / Waste)
        Route::resource('stock-out', StockOutController::class)->only(['index', 'create', 'store', 'show']);

        // Stock Adjustment (Opname Fisik)
        Route::resource('adjustments', StockAdjustmentController::class)->only(['index', 'create', 'store', 'show']);

        // Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');

        // Items Management (Create, Edit, Delete, Import) - Admin Utama & Admin Gudang
        Route::middleware('role:admin_utama,admin,admin_gudang')->group(function () {
            Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
            Route::post('/items', [ItemController::class, 'store'])->name('items.store');
            Route::post('/items/import', [ItemController::class, 'import'])->name('items.import');
            Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
            Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
            Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
        });

        // Items: Viewable by WMS users
        Route::get('/items', [ItemController::class, 'index'])->name('items.index');
        Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');

        // Admin Gudang & Admin Utama Routes for Masters
        Route::middleware('role:admin_utama,admin,admin_gudang')->group(function () {
            Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('suppliers', SupplierController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::get('/firebase', [FirebaseController::class, 'index'])->name('firebase.index');
        });

        // User Management (Kelola User WMS & Kasir) - Admin Utama only
        Route::middleware('role:admin_utama,admin')->group(function () {
            Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        });

        // Firebase Data Export & Import
        Route::get('/firebase/export', [FirebaseController::class, 'exportData'])->name('firebase.export');
        Route::post('/firebase/import', [FirebaseController::class, 'importData'])->name('firebase.import');
    });

    // POS (Point of Sale) Routes (Blocked for WMS-only accounts; accessible by kasir & admin_utama)
    Route::middleware('role:admin_utama,admin,kasir')->prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout');
        Route::get('/orders', [PosController::class, 'orders'])->name('orders.index');
        Route::get('/orders/{order}', [PosController::class, 'showOrder'])->name('orders.show');
        Route::get('/settings', [PosController::class, 'settings'])->name('settings');
        Route::post('/settings', [PosController::class, 'updateSettings'])->name('settings.update');

        Route::get('/menus', [PosMenuController::class, 'index'])->name('menus.index');
        Route::middleware('role:admin_utama,admin')->group(function () {
            Route::post('/menus', [PosMenuController::class, 'store'])->name('menus.store');
            Route::put('/menus/{menu}', [PosMenuController::class, 'update'])->name('menus.update');
            Route::delete('/menus/{menu}', [PosMenuController::class, 'destroy'])->name('menus.destroy');
        });
    });
});

Route::middleware(['auth', 'role:admin_utama,admin,admin_gudang,admin_outlet,pegawai'])
    ->prefix('wms')->controller(\App\Http\Controllers\WarehouseOperationsController::class)
    ->group(function () {
        Route::post('transfers', 'transfer')->name('wms.transfers');
        Route::get('daily', 'daily')->name('wms.daily');
        Route::get('monthly', 'monthly')->name('wms.monthly');
    });
