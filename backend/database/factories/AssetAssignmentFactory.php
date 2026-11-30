<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetAssignment>
 */
class AssetAssignmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'employee_id' => Employee::factory(),
            'assigned_by_user_id' => User::factory(),
            'returned_by_user_id' => null,
            'issued_at' => now(),
            'returned_at' => null,
            'issue_condition' => 'GOOD',
            'return_condition' => null,
            'handover_ref' => 'BA-'.fake()->numerify('#####'),
            'notes' => fake()->sentence(),
        ];
    }
}
