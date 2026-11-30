<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Location;
use App\Models\StockBalance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockBalance>
 */
class StockBalanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_id' => Item::factory()->quantity(),
            'location_id' => Location::factory()->stockLocation(),
            'quantity' => fake()->randomFloat(3, 1, 100),
            'min_quantity' => 5.000,
        ];
    }
}
