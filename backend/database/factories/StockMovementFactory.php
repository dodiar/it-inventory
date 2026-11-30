<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Location;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'movement_no' => 'SM-'.strtoupper(fake()->unique()->bothify('########')),
            'item_id' => Item::factory()->quantity(),
            'from_location_id' => null,
            'to_location_id' => Location::factory()->stockLocation(),
            'employee_id' => null,
            'created_by_user_id' => User::factory(),
            'reversal_of_movement_id' => null,
            'movement_type' => 'RECEIVE',
            'quantity' => fake()->randomFloat(3, 1, 50),
            'reference_no' => 'REF-'.fake()->numerify('#####'),
            'notes' => fake()->sentence(),
            'occurred_at' => now(),
        ];
    }
}
