<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'unit_id' => Unit::factory(),
            'sku' => 'SKU-'.strtoupper(fake()->unique()->bothify('??-####')),
            'name' => ucfirst(fake()->words(3, true)),
            'brand' => fake()->company(),
            'model' => strtoupper(fake()->bothify('M-###?')),
            'tracking_mode' => fake()->randomElement(['SERIALIZED', 'QUANTITY']),
            'min_stock' => fake()->numberBetween(0, 10),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    public function serialized(): static
    {
        return $this->state(fn (): array => ['tracking_mode' => 'SERIALIZED']);
    }

    public function quantity(): static
    {
        return $this->state(fn (): array => ['tracking_mode' => 'QUANTITY']);
    }
}
