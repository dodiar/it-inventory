<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'department_id' => Department::factory(),
            'home_location_id' => Location::factory(),
            'employee_code' => 'EMP-'.fake()->unique()->numerify('######'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'position' => fake()->jobTitle(),
            'is_active' => true,
        ];
    }
}
