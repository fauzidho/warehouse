<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseOperationsController extends Controller
{
    public function transfer(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $v = $request->validate([
            'outlet_id' => 'required|integer|min:1',
            'reference' => 'required|string|alpha_dash:ascii|max:48',
            'items' => 'required|array|list|min:1|max:100',
            'items.*.item_id' => 'required|integer|min:1|distinct',
            'items.*.quantity' => 'required|numeric|decimal:0,2|min:0.01|max:99999999.99',
        ]);

        return DB::transaction(function () use ($v, $request) {
            $main = Location::main()->firstOrFail();
            $to = Location::outlets()->lockForUpdate()->findOrFail($v['outlet_id']);
            $ref = 'TR-' . $to->id . '-' . strtoupper($v['reference']);
            $codes = ['out' => 'OUT-'.$ref, 'in' => 'IN-'.$ref];
            if (StockTransaction::whereIn('transaction_code', array_values($codes))->exists()) {
                throw ValidationException::withMessages(['reference' => 'Referensi sudah diproses.']);
            }
            $sources = Item::where('location_id', $main->id)
                ->whereIn('id', array_column($v['items'], 'item_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($sources->count() !== count($v['items'])) {
                throw ValidationException::withMessages(['items' => 'Setiap bahan harus unik dan berasal dari gudang utama.']);
            }
            $lines = [];
            $total = 0;
            foreach ($v['items'] as $i => $row) {
                $from = $sources->get((int) $row['item_id']);
                $qty = (float) $row['quantity'];
                if (!$from || $qty > $from->current_stock) {
                    throw ValidationException::withMessages(["items.$i" => 'Bahan gudang tidak valid atau stok kurang.']);
                }
                $matches = Item::where('location_id', $to->id)->where('name', $from->name)
                    ->where('category_id', $from->category_id)->where('unit', $from->unit)
                    ->lockForUpdate()->get();
                if ($matches->count() !== 1 || isset($lines[$matches->first()->id])) {
                    throw ValidationException::withMessages(["items.$i" => 'Perlu tepat satu bahan outlet dengan nama, kategori dan satuan yang sama.']);
                }
                $target = $matches->first();
                $subtotal = round($qty * $from->cost_price, 2);
                if ($target->current_stock + $qty > 9999999999.99 || $total + $subtotal > 999999999999.99) {
                    throw ValidationException::withMessages(['items' => 'Jumlah atau nilai melebihi kapasitas penyimpanan.']);
                }
                $total += $subtotal;
                $lines[$target->id] = ['out' => $from, 'in' => $target, 'qty' => $qty, 'subtotal' => $subtotal];
            }
            foreach (['out' => $main, 'in' => $to] as $type => $location) {
                $tx = StockTransaction::create([
                    'transaction_code' => $codes[$type], 'type' => $type,
                    'date' => today()->toDateString(), 'user_id' => $request->user()->id,
                    'location_id' => $location->id, 'reference_number' => $ref,
                    'destination_or_reason' => 'Distribusi ke '.$to->name,
                    'total_cost' => round($total, 2),
                ]);
                foreach ($lines as $line) {
                    $item = $line[$type];
                    StockTransactionItem::create([
                        'stock_transaction_id' => $tx->id, 'item_id' => $item->id,
                        'location_id' => $location->id, 'quantity' => $line['qty'],
                        'unit_cost' => $line['out']->cost_price, 'subtotal' => $line['subtotal'],
                    ]);
                    $item->current_stock = round($item->current_stock + ($type === 'in' ? 1 : -1) * $line['qty'], 2);
                    $item->save();
                }
            }
            return response()->json(['reference' => $ref, 'codes' => $codes, 'total' => round($total, 2)], 201);
        }, 3);
    }

    private function location(Request $request): int
    {
        $request->validate(['location_id' => 'sometimes|integer|min:1']);
        abort_unless($request->user()->isAdmin() || $request->user()->location_id, 403);
        $id = (int) ($request->input('location_id') ?? $request->user()->assignedLocationId());
        abort_unless($id && $request->user()->canAccessLocationId($id), 403);
        return Location::findOrFail($id)->id;
    }

    public function daily(Request $request)
    {
        $id = $this->location($request);
        $request->validate(['date' => 'sometimes|date_format:Y-m-d', 'type' => 'sometimes|in:in,out,adjustment',
            'category_id' => 'sometimes|integer|min:1', 'item_id' => 'sometimes|integer|min:1']);
        $date = $request->input('date', today()->toDateString());
        $q = DB::table('stock_transaction_items as l')
            ->join('stock_transactions as t', 'l.stock_transaction_id', '=', 't.id')
            ->join('items as i', 'l.item_id', '=', 'i.id')
            ->where('l.location_id', $id)->where('t.location_id', $id)->where('i.location_id', $id)
            ->whereDate('t.date', $date);
        foreach (['type'=>'t.type','category_id'=>'i.category_id','item_id'=>'i.id'] as $key=>$column) {
            if ($request->filled($key)) {
                $q->where($column, $request->input($key));
            }
        }
        $totals = (clone $q)->selectRaw('t.type, i.unit, SUM(l.quantity) as quantity, SUM(l.subtotal) as amount')
            ->groupBy('t.type', 'i.unit')->get();
        $rows = $q->select('t.transaction_code','t.type','t.reference_number','i.id as item_id',
            'i.name','i.unit','l.quantity','l.subtotal')->orderByDesc('l.id')->paginate(50)->withQueryString();
        return response()->json(compact('id','date','totals','rows'));
    }

    public function monthly(Request $request)
    {
        $id = $this->location($request);
        $request->validate(['month' => 'sometimes|date_format:Y-m']);
        $month = $request->input('month', today()->format('Y-m'));
        $counts = StockTransactionItem::where('location_id', $id)
            ->whereHas('transaction', fn($q) => $q->where('location_id', $id)
                ->where('type', 'adjustment')->where('transaction_code','like','MON-%')
                ->whereBetween('date', [$month.'-01', \Carbon\Carbon::parse($month.'-01')->endOfMonth()]))
            ->get()->keyBy('item_id');
        $items = Item::where('location_id', $id)->orderBy('id')->get()->map(function ($item) use ($counts) {
            $line = $counts->get($item->id);
            return ['item_id'=>$item->id, 'name'=>$item->name, 'unit'=>$item->unit,
                'current_stock'=>$item->current_stock, 'counted'=>(bool)$line,
                'difference'=>$line?->quantity, 'details'=>$line?->notes];
        });
        return response()->json(['location_id'=>$id, 'month'=>$month, 'items'=>$items,
            'pending'=>$items->where('counted', false)->count()]);
    }
}
