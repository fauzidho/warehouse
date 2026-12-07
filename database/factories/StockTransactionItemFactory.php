<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Location;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransactionItem>
 */
class StockTransactionItemFactory extends Factory
{
    public function definition(): array
    {
        $qty = fake()->randomElement([0.5, 1.25, 2.25, 3.5]);
        $unitCost = fake()->randomFloat(2, 20000, 180000);

        return [
            'stock_transaction_id' => StockTransaction::factory(),
            'item_id' => Item::factory(),
            'location_id' => Location::mainId() ?? 1,
            'quantity' => $qty,
            'unit_cost' => $unitCost,
            'subtotal' => $qty * $unitCost,
            'expiry_date' => null,
            'notes' => null,
        ];
    }
}
