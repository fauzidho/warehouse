<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $pos_menu_id
 * @property string $item_name
 * @property string $unit
 * @property string|float $quantity
 */
class PosMenuIngredient extends Model
{
    use HasFactory;

    protected $fillable = [
        'pos_menu_id',
        'item_name',
        'unit',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    public function menu()
    {
        return $this->belongsTo(PosMenu::class, 'pos_menu_id');
    }
}
