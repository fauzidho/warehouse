<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLocation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $order_code
 * @property int $location_id
 * @property int $user_id
 * @property int|null $stock_transaction_id
 * @property string|null $customer_name
 * @property string $payment_method
 * @property string|float $subtotal
 * @property string|float $discount
 * @property string|float $total_amount
 * @property string|float $cash_received
 * @property string|float $change_amount
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon $ordered_at
 * @property-read string|null $location
 * @property-read Location|null $locationModel
 */
class PosOrder extends Model
{
    use HasFactory, BelongsToLocation;

    protected $fillable = [
        'order_code',
        'location_id',
        'user_id',
        'stock_transaction_id',
        'customer_name',
        'payment_method',
        'subtotal',
        'discount',
        'total_amount',
        'cash_received',
        'change_amount',
        'notes',
        'ordered_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'ordered_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function stockTransaction()
    {
        return $this->belongsTo(StockTransaction::class);
    }

    public function items()
    {
        return $this->hasMany(PosOrderItem::class);
    }
}
