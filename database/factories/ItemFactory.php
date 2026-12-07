<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        $fractionalStocks = [0.5, 1.25, 2.25, 3.75, 5.5, 12.25];

        return [
            'category_id' => Category::factory(),
            'location_id' => Location::mainId() ?? 1,
            'name' => 'Bahan ' . ucwords(fake()->unique()->words(2, true)),
            'unit' => 'kg',
            'minimum_stock' => fake()->randomElement([0.5, 1.25, 2.25]),
            'current_stock' => fake()->randomElement($fractionalStocks),
            'cost_price' => fake()->randomFloat(2, 25000, 250000),
            'description' => fake()->sentence(),
        ];
    }
}
