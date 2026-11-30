<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'DEPT-'.strtoupper(fake()->unique()->bothify('??###')),
            'name' => fake()->company().' Dept',
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
