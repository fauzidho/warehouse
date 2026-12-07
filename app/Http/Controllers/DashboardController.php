<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $user = Auth::user();

        // Total items
        $totalItems = Item::accessibleBy($user)->count();

        // Total inventory valuation
        $totalValuation = Item::accessibleBy($user)
            ->select(DB::raw('SUM(current_stock * cost_price) as total'))
            ->value('total') ?? 0;

        // Low stock items
        $lowStockItems = Item::with(['category', 'locationModel'])
            ->accessibleBy($user)
            ->whereColumn('current_stock', '<=', 'minimum_stock')
            ->orderBy('current_stock', 'asc')
            ->get();

        // Out of stock count
        $outOfStockCount = Item::accessibleBy($user)
            ->where('current_stock', '<=', 0)
            ->count();

        // Transactions today
        $todayStockInCount = StockTransaction::accessibleBy($user)
            ->where('type', 'in')
            ->whereDate('date', $today)
            ->count();

        $todayStockOutCount = StockTransaction::accessibleBy($user)
            ->where('type', 'out')
            ->whereDate('date', $today)
            ->count();

        // Expiring batches in next 30 days
        $expiringBatches = StockTransactionItem::with(['item', 'transaction.supplier'])
            ->accessibleBy($user)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>=', $today)
            ->where('expiry_date', '<=', $today->copy()->addDays(30))
            ->orderBy('expiry_date', 'asc')
            ->take(5)
            ->get();

        // Recent 7 transactions
        $recentTransactions = StockTransaction::with(['user', 'supplier', 'items.item', 'locationModel'])
            ->accessibleBy($user)
            ->latest('date')
            ->latest('id')
            ->take(7)
            ->get();

        // Categories summary
        $categories = Category::withCount(['items' => fn($q) => $q->accessibleBy($user)])->get();

        // Daily activity for last 7 days
        $last7Days = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $inCount = StockTransaction::accessibleBy($user)
                ->where('type', 'in')
                ->whereDate('date', $date)
                ->count();
            $outCount = StockTransaction::accessibleBy($user)
                ->where('type', 'out')
                ->whereDate('date', $date)
                ->count();
            $last7Days->push([
                'date' => $date->format('Y-m-d'),
                'day' => $date->translatedFormat('D'),
                'day_full' => $date->translatedFormat('d M'),
                'in' => $inCount,
                'out' => $outCount,
                'total' => $inCount + $outCount,
            ]);
        }

        // Monthly transaction volume (last 6 months) for quick sparkline / comparison
        $monthlyIn = StockTransaction::accessibleBy($user)
            ->where('type', 'in')
            ->where('date', '>=', Carbon::now()->subMonths(6))
            ->sum('total_cost');

        $monthlyOut = StockTransaction::accessibleBy($user)
            ->where('type', 'out')
            ->where('date', '>=', Carbon::now()->subMonths(6))
            ->sum('total_cost');

        return view('dashboard.index', compact(
            'totalItems',
            'totalValuation',
            'lowStockItems',
            'outOfStockCount',
            'todayStockInCount',
            'todayStockOutCount',
            'expiringBatches',
            'recentTransactions',
            'categories',
            'last7Days',
            'monthlyIn',
            'monthlyOut'
        ));
    }
}
