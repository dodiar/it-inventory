<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_id' => Item::factory()->serialized(),
            'current_location_id' => Location::factory(),
            'registered_by_user_id' => User::factory(),
            'asset_tag' => 'AST-'.strtoupper(fake()->unique()->bothify('??-#####')),
            'serial_number' => strtoupper(fake()->unique()->bothify('SN-########')),
            'status' => 'AVAILABLE',
            'asset_condition' => 'GOOD',
            'acquisition_date' => fake()->date(),
            'acquisition_cost' => fake()->randomFloat(2, 100, 3000),
            'warranty_until' => fake()->dateTimeBetween('now', '+3 years')->format('Y-m-d'),
            'notes' => fake()->sentence(),
        ];
    }
}
