<?php

namespace App\Providers;

use App\Models\Item;
use App\Models\StockTransaction;
use App\Policies\ItemPolicy;
use App\Policies\StockTransactionPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useTailwind();
        Gate::policy(Item::class, ItemPolicy::class);
        Gate::policy(StockTransaction::class, StockTransactionPolicy::class);

        // Force HTTPS in production / Vercel to prevent Mixed Content blocking of CSS/JS
        if (app()->environment('production') || env('VERCEL') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Ensure sqlite database file exists if sqlite is configured
        if (config('database.default') === 'sqlite') {
            $sqlitePath = config('database.connections.sqlite.database');
            if ($sqlitePath && $sqlitePath !== ':memory:' && !file_exists($sqlitePath)) {
                $dir = dirname($sqlitePath);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                @touch($sqlitePath);
            }
        }

        // Auto-migrate & seed when running on fresh/serverless environments (Vercel) without git database file
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('users')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
                \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
            }

            // Auto-pull from Firestore once per minute when local inventory is empty on HTTP requests
            if (! app()->runningInConsole() && ! app()->environment('testing')
                && \Illuminate\Support\Facades\Schema::hasTable('items')
                && \App\Models\Item::count() === 0
                && ! \Illuminate\Support\Facades\Cache::has('firestore_auto_pull_checked')) {
                \Illuminate\Support\Facades\Cache::put('firestore_auto_pull_checked', true, 60);
                /** @var \App\Services\FirestoreService $firestore */
                $firestore = app(\App\Services\FirestoreService::class);
                $firestore->pullFromFirestore();
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Auto-provisioning notice: ' . $e->getMessage());
        }

        // Initialize each temporary SQLite copy after migrations and optional import.
        if (!app()->runningInConsole() && !app()->environment('testing')
            && config('database.default') === 'sqlite'
            && config('database.connections.sqlite.database') === '/tmp/database.sqlite') {
            try {
                \App\Console\Commands\SyncOutletCatalog::prepareTemporaryCatalog();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        view()->composer('*', function ($view) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('items')) {
                    $lowCount = Item::accessibleBy(Auth::user())
                        ->whereColumn('current_stock', '<=', 'minimum_stock')
                        ->count();
                    $view->with('globalLowStockCount', $lowCount);
                    return;
                }
            } catch (\Throwable) {
                // Ignore any DB exception if connection/file isn't ready
            }
            $view->with('globalLowStockCount', 0);
        });
    }
}
