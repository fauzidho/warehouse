<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLocation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $transaction_code
 * @property string $type
 * @property \Illuminate\Support\Carbon $date
 * @property int|null $supplier_id
 * @property int $user_id
 * @property int|null $location_id
 * @property string $destination_or_reason
 * @property string|null $reference_number
 * @property string|null $notes
 * @property string|float $total_cost
 * @property-read string|null $location
 * @property-read Location|null $locationModel
 */
class StockTransaction extends Model
{
    use HasFactory, BelongsToLocation;

    protected $fillable = [
        'transaction_code',
        'type', // in, out, adjustment
        'date',
        'supplier_id',
        'user_id',
        'location_id',
        'destination_or_reason',
        'reference_number',
        'notes',
        'total_cost',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_cost' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (StockTransaction $transaction) {
            if (empty($transaction->location_id)) {
                $transaction->location_id = Location::mainId();
            }
        });

        static::saved(function (StockTransaction $transaction) {
            \Illuminate\Support\Facades\DB::afterCommit(function () use ($transaction) {
                try {
                    app(\App\Services\FirestoreService::class)->syncTransaction($transaction);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Firestore transaction sync failed: ' . $e->getMessage());
                }
            });
        });
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(StockTransactionItem::class);
    }

    public function getTypeBadgeAttribute(): array
    {
        return match ($this->type) {
            'in' => [
                'label' => 'Stok Masuk',
                'bg' => 'bg-zinc-800/90 text-zinc-300 border-zinc-700/70',
                'dot' => 'bg-emerald-400',
                'icon' => 'arrow-down-left'
            ],
            'out' => [
                'label' => 'Stok Keluar',
                'bg' => 'bg-zinc-800/90 text-zinc-300 border-zinc-700/70',
                'dot' => 'bg-amber-400',
                'icon' => 'arrow-up-right'
            ],
            'adjustment' => [
                'label' => 'Opname Stok',
                'bg' => 'bg-zinc-800/90 text-zinc-300 border-zinc-700/70',
                'dot' => 'bg-zinc-400',
                'icon' => 'refresh-cw'
            ],
            default => [
                'label' => ucfirst($this->type),
                'bg' => 'bg-zinc-800/90 text-zinc-300 border-zinc-700/70',
                'dot' => 'bg-zinc-400',
                'icon' => 'activity'
            ]
        };
    }
}
