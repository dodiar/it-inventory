<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetMovement>
 */
class AssetMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'assignment_id' => null,
            'from_location_id' => null,
            'to_location_id' => Location::factory(),
            'created_by_user_id' => User::factory(),
            'movement_type' => 'REGISTER',
            'moved_at' => now(),
            'reference_no' => 'AM-'.fake()->numerify('#####'),
            'notes' => fake()->sentence(),
        ];
    }
}
