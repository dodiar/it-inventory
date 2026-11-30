<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\MaintenanceTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceTicket>
 */
class MaintenanceTicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_no' => 'MT-'.strtoupper(fake()->unique()->bothify('########')),
            'asset_id' => Asset::factory(),
            'reported_by_user_id' => User::factory(),
            'handled_by_user_id' => null,
            'issue_description' => fake()->sentence(),
            'status' => 'OPEN',
            'reported_at' => now(),
            'started_at' => null,
            'resolved_at' => null,
            'cost' => 0,
            'resolution_note' => null,
        ];
    }
}
