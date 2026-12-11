<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PosStockApiController extends Controller
{
    /**
     * Deduct stock from an outlet (or warehouse for admin_gudang) upon POS sale.
     * Supports decimal quantities, idempotent reference_number, and row locking.
     */
    public function deduct(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'destination_or_reason' => ['nullable', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $txDate = isset($validated['date'])
            ? Carbon::parse($validated['date'])->toDateString()
            : Carbon::today()->toDateString();

        $requestedLocationId = $user->isAdmin()
            ? ($validated['location_id'] ?? null)
            : $user->assignedLocationId();

        if ($user->isAdmin() && ! $requestedLocationId) {
            $firstItemLoc = Item::whereKey($validated['items'][0]['item_id'])->value('location_id');
            $requestedLocationId = $firstItemLoc ?? Location::mainId();
        }

        // Idempotency guard: if POS retries with the same reference_number at the same location, return existing tx
        if (! empty($validated['reference_number'])) {
            $existing = StockTransaction::with(['locationModel', 'user', 'items.item'])
                ->where('type', 'out')
                ->where('location_id', $requestedLocationId)
                ->where('reference_number', $validated['reference_number'])
                ->first();

            if ($existing) {
                return response()->json([
                    'success' => true,
                    'idempotent_replay' => true,
                    'message' => "Transaksi {$existing->reference_number} sudah diproses sebelumnya.",
                    'data' => $this->formatTransaction($existing),
                ], 200);
            }
        }

        return DB::transaction(function () use ($validated, $user, $txDate, $requestedLocationId) {
            $itemIds = collect($validated['items'])->pluck('item_id')->unique()->sort()->values();
            $lockedItems = Item::whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Aggregate requested qty per item in case a POS receipt references the same ingredient multiple times
            $qtyByItem = [];
            foreach ($validated['items'] as $row) {
                $id = (int) $row['item_id'];
                $qtyByItem[$id] = ($qtyByItem[$id] ?? 0) + (float) $row['quantity'];
            }

            foreach ($qtyByItem as $itemId => $totalRequested) {
                $item = $lockedItems->get($itemId);
                if (! $item) {
                    return response()->json([
                        'success' => false,
                        'message' => "Item ID {$itemId} tidak ditemukan.",
                    ], 404);
                }

                if (! $user->canAccessLocationId($item->location_id)) {
                    return response()->json([
                        'success' => false,
                        'message' => "Akses ditolak: {$item->name} bukan milik lokasi {$user->assignedLocation()}.",
                    ], 403);
                }

                if ((int) $item->location_id !== (int) $requestedLocationId) {
                    return response()->json([
                        'success' => false,
                        'message' => "Semua item dalam satu transaksi harus berasal dari lokasi yang sama.",
                    ], 422);
                }

                if ((float) $item->current_stock < $totalRequested) {
                    return response()->json([
                        'success' => false,
                        'message' => "Stok untuk {$item->name} tidak mencukupi! Tersedia: {$item->current_stock} {$item->unit}, diminta: {$totalRequested} {$item->unit}.",
                        'errors' => [
                            'items' => ["Stok {$item->name} tidak mencukupi (tersedia {$item->current_stock} {$item->unit})."],
                        ],
                    ], 422);
                }
            }

            $totalCost = 0;
            foreach ($validated['items'] as $row) {
                $item = $lockedItems->get((int) $row['item_id']);
                $totalCost += ((float) $row['quantity'] * (float) ($item->cost_price ?? 0));
            }

            $transaction = StockTransaction::create([
                'transaction_code' => $this->nextTransactionCode('out', 'OUT', $txDate),
                'type' => 'out',
                'date' => $txDate,
                'user_id' => $user->id,
                'location_id' => $requestedLocationId,
                'destination_or_reason' => $validated['destination_or_reason'] ?? 'Penjualan POS',
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'total_cost' => $totalCost,
            ]);

            foreach ($validated['items'] as $row) {
                $item = $lockedItems->get((int) $row['item_id']);
                $qty = (float) $row['quantity'];
                $unitCost = (float) ($item->cost_price ?? 0);

                StockTransactionItem::create([
                    'stock_transaction_id' => $transaction->id,
                    'item_id' => $item->id,
                    'location_id' => $item->location_id,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'subtotal' => $qty * $unitCost,
                    'notes' => $row['notes'] ?? null,
                ]);

                $item->current_stock = max(0, (float) $item->current_stock - $qty);
                $item->save();
            }

            $transaction->load(['locationModel', 'user', 'items.item']);

            return response()->json([
                'success' => true,
                'idempotent_replay' => false,
                'message' => "Pengeluaran stok {$transaction->transaction_code} berhasil dicatat.",
                'data' => $this->formatTransaction($transaction),
            ], 201);
        });
    }

    /**
     * Record stock-in (e.g., receiving from supplier / warehouse transfer) via API.
     */
    public function stockIn(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'destination_or_reason' => ['nullable', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.expiry_date' => ['nullable', 'date'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $txDate = isset($validated['date'])
            ? Carbon::parse($validated['date'])->toDateString()
            : Carbon::today()->toDateString();

        $requestedLocationId = $user->isAdmin()
            ? ($validated['location_id'] ?? Item::whereKey($validated['items'][0]['item_id'])->value('location_id') ?? Location::mainId())
            : $user->assignedLocationId();

        return DB::transaction(function () use ($validated, $user, $txDate, $requestedLocationId) {
            $itemIds = collect($validated['items'])->pluck('item_id')->unique()->sort()->values();
            $lockedItems = Item::whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($itemIds as $itemId) {
                $item = $lockedItems->get((int) $itemId);
                if (! $item) {
                    return response()->json([
                        'success' => false,
                        'message' => "Item ID {$itemId} tidak ditemukan.",
                    ], 404);
                }
                if (! $user->canAccessLocationId($item->location_id)) {
                    return response()->json([
                        'success' => false,
                        'message' => "Akses ditolak: {$item->name} bukan milik lokasi {$user->assignedLocation()}.",
                    ], 403);
                }
                if ((int) $item->location_id !== (int) $requestedLocationId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Semua item dalam satu transaksi harus berasal dari lokasi yang sama.',
                    ], 422);
                }
            }

            $totalCost = 0;
            foreach ($validated['items'] as $row) {
                $item = $lockedItems->get((int) $row['item_id']);
                $unitCost = isset($row['unit_cost']) ? (float) $row['unit_cost'] : (float) ($item->cost_price ?? 0);
                $totalCost += ((float) $row['quantity'] * $unitCost);
            }

            $transaction = StockTransaction::create([
                'transaction_code' => $this->nextTransactionCode('in', 'IN', $txDate),
                'type' => 'in',
                'date' => $txDate,
                'supplier_id' => $validated['supplier_id'] ?? null,
                'user_id' => $user->id,
                'location_id' => $requestedLocationId,
                'destination_or_reason' => $validated['destination_or_reason'] ?? 'Penerimaan Stok API',
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'total_cost' => $totalCost,
            ]);

            foreach ($validated['items'] as $row) {
                $item = $lockedItems->get((int) $row['item_id']);
                $qty = (float) $row['quantity'];
                $unitCost = isset($row['unit_cost']) ? (float) $row['unit_cost'] : (float) ($item->cost_price ?? 0);

                StockTransactionItem::create([
                    'stock_transaction_id' => $transaction->id,
                    'item_id' => $item->id,
                    'location_id' => $item->location_id,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'subtotal' => $qty * $unitCost,
                    'expiry_date' => ! empty($row['expiry_date']) ? $row['expiry_date'] : null,
                    'notes' => $row['notes'] ?? null,
                ]);

                $item->current_stock = (float) $item->current_stock + $qty;
                if ($unitCost > 0) {
                    $item->cost_price = $unitCost;
                }
                $item->save();
            }

            $transaction->load(['locationModel', 'supplier', 'user', 'items.item']);

            return response()->json([
                'success' => true,
                'message' => "Stok masuk {$transaction->transaction_code} berhasil dicatat.",
                'data' => $this->formatTransaction($transaction),
            ], 201);
        });
    }

    public function transactions(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = StockTransaction::with(['locationModel', 'supplier', 'user', 'items.item'])
            ->accessibleBy($user);

        if ($user->isAdmin() && $request->filled('location_id')) {
            $query->forLocation($request->input('location_id'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('reference_number')) {
            $query->where('reference_number', $request->input('reference_number'));
        }
        if ($request->filled('start_date')) {
            $query->whereDate('date', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('date', '<=', $request->input('end_date'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('destination_or_reason', 'like', "%{$search}%");
            });
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));
        $paginator = $query->latest('date')->latest('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator->getCollection()->map(fn (StockTransaction $tx) => $this->formatTransaction($tx)),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function showTransaction(StockTransaction $transaction): JsonResponse
    {
        Gate::authorize('view', $transaction);
        $transaction->load(['locationModel', 'supplier', 'user', 'items.item.category']);

        return response()->json([
            'success' => true,
            'data' => $this->formatTransaction($transaction),
        ]);
    }

    private function nextTransactionCode(string $type, string $prefix, string $date): string
    {
        $datePrefix = Carbon::parse($date)->format('Ymd');
        $pattern = "{$prefix}-{$datePrefix}-";
        $latestCode = StockTransaction::where('type', $type)
            ->where('transaction_code', 'like', $pattern . '%')
            ->orderBy('transaction_code', 'desc')
            ->value('transaction_code');

        $nextSeq = $latestCode ? ((int) substr($latestCode, strlen($pattern))) + 1 : 1;

        return $pattern . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    private function formatTransaction(StockTransaction $tx): array
    {
        return [
            'id' => $tx->id,
            'transaction_code' => $tx->transaction_code,
            'type' => $tx->type,
            'date' => $tx->date?->format('Y-m-d') ?? (string) $tx->date,
            'location_id' => $tx->location_id,
            'location' => $tx->locationModel ? [
                'id' => $tx->locationModel->id,
                'code' => $tx->locationModel->code,
                'name' => $tx->locationModel->name,
            ] : null,
            'destination_or_reason' => $tx->destination_or_reason,
            'reference_number' => $tx->reference_number,
            'notes' => $tx->notes,
            'total_cost' => (float) $tx->total_cost,
            'user' => $tx->user ? [
                'id' => $tx->user->id,
                'name' => $tx->user->name,
                'username' => $tx->user->username,
            ] : null,
            'supplier' => $tx->supplier ? [
                'id' => $tx->supplier->id,
                'name' => $tx->supplier->name,
            ] : null,
            'items' => $tx->items->map(fn (StockTransactionItem $ti) => [
                'id' => $ti->id,
                'item_id' => $ti->item_id,
                'item_name' => $ti->item?->name,
                'unit' => $ti->item?->unit,
                'quantity' => (float) $ti->quantity,
                'unit_cost' => (float) $ti->unit_cost,
                'subtotal' => (float) $ti->subtotal,
                'current_stock_after' => $ti->item ? (float) $ti->item->current_stock : null,
                'expiry_date' => $ti->expiry_date?->format('Y-m-d'),
                'notes' => $ti->notes,
            ])->values(),
            'created_at' => $tx->created_at?->toISOString(),
        ];
    }
}
