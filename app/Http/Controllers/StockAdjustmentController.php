<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StockAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $query = StockTransaction::with(['user', 'items.item', 'locationModel'])
            ->accessibleBy(Auth::user())
            ->where('type', 'adjustment');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('destination_or_reason', 'like', "%{$search}%");
            });
        }

        $adjustments = $query->latest('date')->latest('id')->paginate(12)->withQueryString();

        return view('adjustments.index', compact('adjustments'));
    }

    public function create(Request $request)
    {
        $categoryId = $request->input('category_id');
        $query = Item::with(['category', 'locationModel'])
            ->accessibleBy(Auth::user())
            ->orderBy('name');

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->integer('location_id'));
        }
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $items = $query->get();
        $categories = Category::orderBy('name')->get();
        $today = Carbon::today()->toDateString();

        return view('adjustments.create', compact('items', 'categories', 'today', 'categoryId'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'monthly' => ['sometimes', 'boolean'],
            'adjustments.*.system_stock' => ['required_if:monthly,1,true', 'numeric'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'adjustments' => ['required', 'array', 'min:1'],
            'adjustments.*.item_id' => ['required', 'integer', 'distinct', 'exists:items,id'],
            'adjustments.*.physical_stock' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'adjustments.*.reason' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($validated, $user) {
            $rows = $validated['adjustments'];
            $locked = Item::whereIn('id', array_column($rows, 'item_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($locked->count() !== count($rows) || (!$user->isAdmin() && !$user->location_id)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'adjustments' => 'Periksa akun lokasi dan daftar bahan.',
                ]);
            }
            $txLocationId = $locked->first()?->location_id;
            foreach ($rows as $row) {
                $item = $locked->get((int) $row['item_id']);
                if (!$item || !$txLocationId || !$user->canAccessLocationId($txLocationId)
                    || (int) $item->location_id !== (int) $txLocationId) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'adjustments' => 'Gunakan satu lokasi yang diizinkan per transaksi.',
                    ]);
                }
                if (!empty($validated['monthly']) &&
                    (!isset($row['system_stock']) || (float) $row['system_stock'] !== (float) $item->current_stock)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'adjustments' => 'Stok berubah. Muat ulang dan hitung kembali.',
                    ]);
                }
            }
            $datePrefix = Carbon::parse($validated['date'])->format('Ymd');
            $transactionCode = "ADJ-{$datePrefix}-" . bin2hex(random_bytes(8));
            $monthly = !empty($validated['monthly']);
            if ($monthly) {
                $date = Carbon::parse($validated['date']);
                $exists = StockTransactionItem::whereIn('item_id', $locked->keys())
                    ->whereHas('transaction', fn($q) => $q->where('location_id', $txLocationId)
                        ->where('type', 'adjustment')->where('transaction_code', 'like', 'MON-%')
                        ->whereBetween('date', [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()]))
                    ->exists();
                if ($exists) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'adjustments' => 'Bahan sudah diopname pada bulan tersebut.',
                    ]);
                }
                $transactionCode = 'MON-' . substr($transactionCode, 4);
            }

            $adjustedItems = [];
            $totalCostImpact = 0;

            foreach ($validated['adjustments'] as $adj) {
                $item = $locked->get((int) $adj['item_id']);
                $physicalStock = floatval($adj['physical_stock']);
                $systemStock = floatval($item->current_stock);
                $diff = round($physicalStock - $systemStock, 2);

                // Hanya simpan item yang ada selisih, atau semua jika sengaja di-opname
                if ($monthly || abs($diff) > 0.001 || !empty($adj['reason'])) {
                    $adjustedItems[] = [
                        'item' => $item,
                        'diff' => $diff,
                        'physical_stock' => $physicalStock,
                        'system_stock' => $systemStock,
                        'reason' => $adj['reason'] ?? 'Opname Fisik',
                    ];

                    $totalCostImpact += abs($diff * ($item->cost_price ?? 0));
                }
            }

            if (empty($adjustedItems)) {
                return back()->withInput()->with('warning', 'Tidak ada selisih stok fisik vs sistem yang dicatat.');
            }

            $transaction = StockTransaction::create([
                'transaction_code' => $transactionCode,
                'type' => 'adjustment',
                'date' => $validated['date'],
                'user_id' => Auth::id(),
                'location_id' => $txLocationId,
                'destination_or_reason' => $monthly ? 'Opname bulanan' : 'Opname fisik',
                'reference_number' => $validated['reference_number'] ?? 'SO-' . $datePrefix,
                'notes' => $validated['notes'] ?? null,
                'total_cost' => $totalCostImpact,
            ]);

            foreach ($adjustedItems as $adjData) {
                $item = $adjData['item'];
                $diff = $adjData['diff'];

                StockTransactionItem::create([
                    'stock_transaction_id' => $transaction->id,
                    'item_id' => $item->id,
                    'location_id' => $item->location_id ?? $txLocationId,
                    'quantity' => $diff, // Bisa positif (lebih) atau negatif (kurang)
                    'unit_cost' => $item->cost_price ?? 0,
                    'subtotal' => abs($diff * ($item->cost_price ?? 0)),
                    'notes' => "Sistem: {$adjData['system_stock']} {$item->unit} -> Fisik: {$adjData['physical_stock']} {$item->unit} (" . ($diff >= 0 ? "+{$diff}" : "{$diff}") . "). Ket: {$adjData['reason']}",
                ]);

                // Update actual stock
                $item->current_stock = $adjData['physical_stock'];
                $item->save();
            }

            if ($monthly && request()->expectsJson()) {
                return response()->json(['code'=>$transaction->transaction_code, 'count'=>count($adjustedItems)], 201);
            }
            return redirect()->route('adjustments.show', $transaction)
                ->with('success', "Stock Opname {$transaction->transaction_code} berhasil diproses dan stok disesuaikan.");
        }, 3);
    }

    public function show(StockTransaction $adjustment)
    {
        Gate::authorize('view', $adjustment);

        $adjustment->load(['user', 'locationModel', 'items.item.category']);

        return view('adjustments.show', compact('adjustment'));
    }
}
