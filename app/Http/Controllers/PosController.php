<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use App\Models\PosMenu;
use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PosController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $activeLocation = $this->resolveActiveLocation($user);

        $locationItems = Item::where('location_id', $activeLocation->id)
            ->get()
            ->keyBy(fn (Item $item) => strtolower(trim($item->name)));

        $menus = PosMenu::with('ingredients')
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(function (PosMenu $menu) use ($locationItems) {
                $missing = [];
                $available = true;

                foreach ($menu->ingredients as $ing) {
                    $key = strtolower(trim($ing->item_name));
                    $stockItem = $locationItems->get($key);

                    if (! $stockItem || (float) $stockItem->current_stock < (float) $ing->quantity) {
                        $available = false;
                        $missing[] = $ing->item_name;
                    }
                }

                return [
                    'id' => $menu->id,
                    'name' => $menu->name,
                    'category' => $menu->category,
                    'price' => (float) $menu->price,
                    'description' => $menu->description,
                    'is_available' => $available,
                    'missing_ingredients' => $missing,
                    'ingredients' => $menu->ingredients->map(fn ($ing) => [
                        'item_name' => $ing->item_name,
                        'quantity' => (float) $ing->quantity,
                        'unit' => $ing->unit,
                    ])->values(),
                ];
            });

        $categories = $menus->pluck('category')->unique()->values();

        $todayOrders = PosOrder::where('location_id', $activeLocation->id)
            ->whereDate('ordered_at', Carbon::today());

        $todayOrderCount = (clone $todayOrders)->count();
        $todaySales = (float) ((clone $todayOrders)->sum('total_amount') ?? 0);

        return view('pos.index', compact(
            'menus',
            'categories',
            'activeLocation',
            'todayOrderCount',
            'todaySales'
        ));
    }

    public function checkout(Request $request): JsonResponse
    {
        $user = Auth::user();
        $activeLocation = $this->resolveActiveLocation($user);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.pos_menu_id' => ['required', 'integer', 'exists:pos_menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in(['cash', 'qris', 'debit'])],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'cash_received' => ['nullable', 'numeric', 'min:0'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        return DB::transaction(function () use ($validated, $user, $activeLocation) {
            $menuIds = collect($validated['items'])->pluck('pos_menu_id')->unique();
            $menus = PosMenu::with('ingredients')
                ->whereIn('id', $menuIds)
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $requiredByIngredient = [];

            foreach ($validated['items'] as $line) {
                $menu = $menus->get((int) $line['pos_menu_id']);
                if (! $menu || ! $menu->is_active) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Menu yang dipilih tidak tersedia.',
                    ], 422);
                }

                $qty = (int) $line['quantity'];
                $subtotal += ((float) $menu->price * $qty);

                foreach ($menu->ingredients as $ing) {
                    $key = strtolower(trim($ing->item_name));
                    if (! isset($requiredByIngredient[$key])) {
                        $requiredByIngredient[$key] = [
                            'item_name' => $ing->item_name,
                            'unit' => $ing->unit,
                            'quantity' => 0.0,
                        ];
                    }
                    $requiredByIngredient[$key]['quantity'] += ((float) $ing->quantity * $qty);
                }
            }

            $discount = min($subtotal, (float) ($validated['discount'] ?? 0));
            $totalAmount = max(0, $subtotal - $discount);
            $paymentMethod = $validated['payment_method'];
            $cashReceived = $paymentMethod === 'cash'
                ? (float) ($validated['cash_received'] ?? 0)
                : $totalAmount;

            if ($paymentMethod === 'cash' && $cashReceived < $totalAmount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Uang tunai yang diterima kurang dari total tagihan.',
                ], 422);
            }

            $changeAmount = $paymentMethod === 'cash' ? max(0, $cashReceived - $totalAmount) : 0;

            // Lock all items in active location to prevent concurrent overselling
            $lockedItems = Item::where('location_id', $activeLocation->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy(fn (Item $item) => strtolower(trim($item->name)));

            foreach ($requiredByIngredient as $key => $req) {
                $stockItem = $lockedItems->get($key);
                if (! $stockItem) {
                    return response()->json([
                        'success' => false,
                        'message' => "Bahan baku '{$req['item_name']}' belum terdaftar di {$activeLocation->name}.",
                    ], 422);
                }

                if ((float) $stockItem->current_stock < $req['quantity']) {
                    $avail = (float) $stockItem->current_stock;
                    return response()->json([
                        'success' => false,
                        'message' => "Stok '{$stockItem->name}' di {$activeLocation->name} tidak mencukupi (tersedia {$avail} {$stockItem->unit}, butuh {$req['quantity']} {$req['unit']}).",
                    ], 422);
                }
            }

            $today = Carbon::today()->toDateString();
            $orderCode = $this->nextOrderCode($today);
            $stockTx = null;

            // Deduct warehouse/outlet stock if menu(s) have recipe ingredients
            if (! empty($requiredByIngredient)) {
                $totalIngredientCost = 0;
                foreach ($requiredByIngredient as $key => $req) {
                    $stockItem = $lockedItems->get($key);
                    $totalIngredientCost += ($req['quantity'] * (float) ($stockItem->cost_price ?? 0));
                }

                $stockTx = StockTransaction::create([
                    'transaction_code' => $this->nextStockOutCode($today),
                    'type' => 'out',
                    'date' => $today,
                    'user_id' => $user->id,
                    'location_id' => $activeLocation->id,
                    'destination_or_reason' => "Penjualan POS ({$activeLocation->name})",
                    'reference_number' => $orderCode,
                    'notes' => $validated['notes'] ?? 'Pemotongan stok otomatis dari transaksi POS',
                    'total_cost' => $totalIngredientCost,
                ]);

                foreach ($requiredByIngredient as $key => $req) {
                    $stockItem = $lockedItems->get($key);
                    $unitCost = (float) ($stockItem->cost_price ?? 0);

                    StockTransactionItem::create([
                        'stock_transaction_id' => $stockTx->id,
                        'item_id' => $stockItem->id,
                        'location_id' => $activeLocation->id,
                        'quantity' => $req['quantity'],
                        'unit_cost' => $unitCost,
                        'subtotal' => $req['quantity'] * $unitCost,
                        'notes' => "POS Order {$orderCode}",
                    ]);

                    $stockItem->current_stock = max(0, (float) $stockItem->current_stock - $req['quantity']);
                    $stockItem->save();
                }
            }

            $order = PosOrder::create([
                'order_code' => $orderCode,
                'location_id' => $activeLocation->id,
                'user_id' => $user->id,
                'stock_transaction_id' => $stockTx?->id,
                'customer_name' => $validated['customer_name'] ?? null,
                'payment_method' => $paymentMethod,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
                'notes' => $validated['notes'] ?? null,
                'ordered_at' => now(),
            ]);

            foreach ($validated['items'] as $line) {
                $menu = $menus->get((int) $line['pos_menu_id']);
                $qty = (int) $line['quantity'];
                $unitPrice = (float) $menu->price;

                PosOrderItem::create([
                    'pos_order_id' => $order->id,
                    'pos_menu_id' => $menu->id,
                    'menu_name' => $menu->name,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $unitPrice * $qty,
                    'notes' => $line['notes'] ?? null,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => "Pesanan {$order->order_code} berhasil dibayar.",
                'order_id' => $order->id,
                'order_code' => $order->order_code,
                'receipt_url' => route('pos.orders.show', $order),
            ], 201);
        });
    }

    public function orders(Request $request)
    {
        $user = Auth::user();
        $activeLocation = $this->resolveActiveLocation($user);

        $query = PosOrder::with(['user', 'locationModel', 'items', 'stockTransaction'])
            ->accessibleBy($user);

        if ($user->isAdmin() && $request->filled('location_id') && $request->location_id !== 'all') {
            $query->where('location_id', $request->location_id);
        } elseif (! $user->isAdmin()) {
            $query->where('location_id', $activeLocation->id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('ordered_at', $request->date);
        }

        $orders = $query->latest('ordered_at')->latest('id')->paginate(15)->withQueryString();
        $locations = Location::orderBy('id')->get();

        return view('pos.orders', compact('orders', 'activeLocation', 'locations'));
    }

    public function showOrder(PosOrder $order)
    {
        $user = Auth::user();
        if (! $user->canAccessLocationId($order->location_id)) {
            abort(403, 'Akses Ditolak: Struk ini bukan milik lokasi outlet Anda.');
        }

        $order->load(['user', 'locationModel', 'items', 'stockTransaction.items.item']);
        $activeLocation = $order->locationModel ?? $this->resolveActiveLocation($user);

        return view('pos.receipt', compact('order', 'activeLocation'));
    }

    public function settings()
    {
        $user = Auth::user();
        $activeLocation = $this->resolveActiveLocation($user);
        $locations = $user->isAdmin()
            ? Location::orderBy('id')->get()
            : Location::where('id', $activeLocation->id)->get();

        return view('pos.settings', compact('activeLocation', 'locations'));
    }

    public function updateSettings(Request $request)
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            $validated = $request->validate([
                'location_id' => ['required', 'integer', 'exists:locations,id'],
                'address' => ['nullable', 'string', 'max:255'],
            ]);

            $location = Location::findOrFail($validated['location_id']);
            if ($request->has('address')) {
                $location->address = $validated['address'];
                $location->save();
            }

            $request->session()->put('pos_location_id', $location->id);

            return redirect()->route('pos.settings')
                ->with('success', "POS sekarang terhubung ke {$location->name} dan alamat outlet diperbarui.");
        }

        $validated = $request->validate([
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $location = Location::findOrFail($user->assignedLocationId());
        $location->address = $validated['address'] ?? $location->address;
        $location->save();

        return redirect()->route('pos.settings')
            ->with('success', "Alamat struk {$location->name} berhasil diperbarui.");
    }

    protected function resolveActiveLocation(User $user): Location
    {
        if ($user->isAdmin()) {
            $sessionLocId = session('pos_location_id');
            if ($sessionLocId) {
                $loc = Location::find($sessionLocId);
                if ($loc) {
                    return $loc;
                }
            }
        }

        $assignedId = $user->assignedLocationId();
        return Location::find($assignedId) ?? Location::firstOrFail();
    }

    private function nextOrderCode(string $date): string
    {
        $datePrefix = Carbon::parse($date)->format('Ymd');
        $pattern = "POS-{$datePrefix}-";
        $latest = PosOrder::where('order_code', 'like', $pattern . '%')
            ->orderBy('order_code', 'desc')
            ->value('order_code');

        $nextSeq = $latest ? ((int) substr($latest, strlen($pattern))) + 1 : 1;

        return $pattern . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    private function nextStockOutCode(string $date): string
    {
        $datePrefix = Carbon::parse($date)->format('Ymd');
        $pattern = "OUT-{$datePrefix}-";
        $latest = StockTransaction::where('type', 'out')
            ->where('transaction_code', 'like', $pattern . '%')
            ->orderBy('transaction_code', 'desc')
            ->value('transaction_code');

        $nextSeq = $latest ? ((int) substr($latest, strlen($pattern))) + 1 : 1;

        return $pattern . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
