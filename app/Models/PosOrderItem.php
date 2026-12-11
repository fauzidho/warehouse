<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $pos_order_id
 * @property int|null $pos_menu_id
 * @property string $menu_name
 * @property int $quantity
 * @property string|float $unit_price
 * @property string|float $subtotal
 * @property string|null $notes
 */
class PosOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'pos_order_id',
        'pos_menu_id',
        'menu_name',
        'quantity',
        'unit_price',
        'subtotal',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function order()
    {
        return $this->belongsTo(PosOrder::class, 'pos_order_id');
    }

    public function menu()
    {
        return $this->belongsTo(PosMenu::class, 'pos_menu_id');
    }
}
