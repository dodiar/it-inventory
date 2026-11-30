<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'code' => 'LOC-'.strtoupper(fake()->unique()->bothify('??###')),
            'name' => fake()->city().' Office',
            'location_type' => fake()->randomElement(['OFFICE', 'BUILDING', 'FLOOR', 'ROOM', 'WAREHOUSE']),
            'is_stock_location' => false,
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }

    public function stockLocation(): static
    {
        return $this->state(fn (): array => [
            'location_type' => 'WAREHOUSE',
            'is_stock_location' => true,
        ]);
    }
}
