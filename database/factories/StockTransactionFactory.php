<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransaction>
 */
class StockTransactionFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(['in', 'out', 'adjustment']);
        $prefix = match ($type) {
            'in' => 'IN',
            'out' => 'OUT',
            default => 'ADJ',
        };

        return [
            'transaction_code' => $prefix . '-' . date('Ymd') . '-' . fake()->unique()->numerify('####'),
            'type' => $type,
            'date' => now()->toDateString(),
            'supplier_id' => null,
            'user_id' => User::factory(),
            'location_id' => Location::mainId() ?? 1,
            'destination_or_reason' => 'Operasional Bar & Gudang',
            'reference_number' => strtoupper(fake()->bothify('REF-####')),
            'notes' => null,
            'total_cost' => fake()->randomFloat(2, 10000, 500000),
        ];
    }
}
