<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLocation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $category_id
 * @property int|null $location_id
 * @property string $name
 * @property string $unit
 * @property string|float $minimum_stock
 * @property string|float $current_stock
 * @property string|float $cost_price
 * @property string|null $description
 * @property-read string|null $location
 * @property-read Location|null $locationModel
 */
class Item extends Model
{
    use HasFactory, BelongsToLocation;

    protected $fillable = [
        'category_id',
        'location_id',
        'name',
        'unit',
        'minimum_stock',
        'current_stock',
        'cost_price',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'minimum_stock' => 'decimal:2',
            'current_stock' => 'decimal:2',
            'cost_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Item $item) {
            if (empty($item->location_id)) {
                $item->location_id = Location::mainId();
            }
        });

        static::saved(function (Item $item) {
            \Illuminate\Support\Facades\DB::afterCommit(function () use ($item) {
                try {
                    app(\App\Services\FirestoreService::class)->syncItem($item);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Firestore item sync failed: ' . $e->getMessage());
                }
            });
        });

        static::deleted(function (Item $item) {
            try {
                app(\App\Services\FirestoreService::class)->deleteItem($item->id);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Firestore item delete failed: ' . $e->getMessage());
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function transactionItems()
    {
        return $this->hasMany(StockTransactionItem::class);
    }

    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->minimum_stock;
    }

    public function isOutOfStock(): bool
    {
        return $this->current_stock <= 0;
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('current_stock', '<=', 'minimum_stock');
    }
}
