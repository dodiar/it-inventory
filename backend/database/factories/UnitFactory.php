<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    public function definition(): array
    {
        $code = strtoupper(fake()->unique()->bothify('U###'));

        return [
            'code' => $code,
            'name' => 'Unit '.$code,
            'symbol' => strtolower($code),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
