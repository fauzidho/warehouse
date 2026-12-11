<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'type',
        'is_main',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Location $location) {
            try {
                app(\App\Services\FirestoreService::class)->syncLocation($location);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Firestore location sync failed: ' . $e->getMessage());
            }
        });
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function items()
    {
        return $this->hasMany(Item::class);
    }

    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function stockTransactionItems()
    {
        return $this->hasMany(StockTransactionItem::class);
    }

    public function scopeMain($query)
    {
        return $query->where('is_main', true);
    }

    public function scopeOutlets($query)
    {
        return $query->where('is_main', false);
    }

    public static function mainLocation(): ?self
    {
        return static::where('is_main', true)->first();
    }

    public static function mainId(): ?int
    {
        return static::where('is_main', true)->value('id');
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
}
