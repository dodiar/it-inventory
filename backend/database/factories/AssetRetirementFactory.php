<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetRetirement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetRetirement>
 */
class AssetRetirementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'approved_by_user_id' => User::factory(),
            'recorded_by_user_id' => User::factory(),
            'retirement_type' => 'DISPOSED',
            'reason' => fake()->sentence(),
            'reference_no' => 'RET-'.fake()->numerify('#####'),
            'effective_at' => now(),
            'notes' => fake()->sentence(),
        ];
    }
}
