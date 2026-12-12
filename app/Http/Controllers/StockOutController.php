<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StockOutController extends Controller
{
    public function index(Request $request)
    {
        $query = StockTransaction::with(['user', 'items.item', 'locationModel'])
            ->accessibleBy(Auth::user())
            ->where('type', 'out');

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->integer('location_id'));
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('destination_or_reason', 'like', "%{$search}%");
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('date', '<=', $request->end_date);
        }

        $transactions = $query->latest('date')->latest('id')->paginate(12)->withQueryString();

        return view('stock_out.index', compact('transactions'));
    }

    public function create()
    {
        $items = Item::with(['category', 'locationModel'])
            ->accessibleBy(Auth::user())
            ->where('current_stock', '>', 0)
            ->orderBy('name')
            ->get();
        $today = Carbon::today()->toDateString();

        $destinations = [
            'Pemakaian Bar Espresso' => 'Pemakaian Bar Espresso (Kopi, Susu, Sirup)',
            'Pemakaian Kitchen / Dapur' => 'Pemakaian Kitchen / Dapur (Makanan & Snack)',
            'Bahan Rusak / Basi / Spillage' => 'Bahan Rusak / Basi / Tercecer (Waste)',
            'Sampel / Tasting / Kalibrasi' => 'Sampel / Tasting / Kalibrasi Resep Barista',
            'Event & Catering Luar' => 'Event & Catering Luar Kedai',
            'Lainnya' => 'Lainnya / Non-rutin',
        ];

        return view('stock_out.create', compact('items', 'today', 'destinations'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'destination_or_reason' => ['required', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'distinct', 'exists:items,id'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'items.*.notes' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($validated, $user) {
            $rows = $validated['items'];
            $locked = Item::whereIn('id', array_column($rows, 'item_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($locked->count() !== count($rows) || (!$user->isAdmin() && !$user->location_id)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => 'Periksa akun lokasi dan daftar bahan.',
                ]);
            }
            $txLocationId = $locked->first()?->location_id;
            foreach ($rows as $row) {
                $item = $locked->get((int) $row['item_id']);
                if (!$item || !$txLocationId || !$user->canAccessLocationId($txLocationId)
                    || (int) $item->location_id !== (int) $txLocationId) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => 'Gunakan satu lokasi yang diizinkan per transaksi.',
                    ]);
                }
                if ($row['quantity'] > $item->current_stock) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => "Stok {$item->name} tidak mencukupi.",
                    ]);
                }
            }
            $datePrefix = Carbon::parse($validated['date'])->format('Ymd');
            $transactionCode = "OUT-{$datePrefix}-" . bin2hex(random_bytes(8));

            $totalCost = 0;
            foreach ($validated['items'] as $it) {
                $item = $locked->get((int) $it['item_id']);
                $totalCost += ($it['quantity'] * ($item->cost_price ?? 0));
            }

            $transaction = StockTransaction::create([
                'transaction_code' => $transactionCode,
                'type' => 'out',
                'date' => $validated['date'],
                'user_id' => Auth::id(),
                'location_id' => $txLocationId,
                'destination_or_reason' => $validated['destination_or_reason'],
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'total_cost' => $totalCost,
            ]);

            foreach ($validated['items'] as $itemData) {
                $item = $locked->get((int) $itemData['item_id']);
                $subtotal = $itemData['quantity'] * ($item->cost_price ?? 0);

                StockTransactionItem::create([
                    'stock_transaction_id' => $transaction->id,
                    'item_id' => $itemData['item_id'],
                    'location_id' => $item->location_id ?? $txLocationId,
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $item->cost_price ?? 0,
                    'subtotal' => $subtotal,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // Kurangi stok
                $item->current_stock -= $itemData['quantity'];
                $item->current_stock = round($item->current_stock, 2);
                $item->save();
            }

            return redirect()->route('stock-out.show', $transaction)
                ->with('success', "Pengeluaran stok {$transaction->transaction_code} berhasil dicatat!");
        }, 3);
    }

    public function show(StockTransaction $stockOut)
    {
        Gate::authorize('view', $stockOut);

        $stockOut->load(['user', 'locationModel', 'items.item.category']);

        return view('stock_out.show', compact('stockOut'));
    }
}
