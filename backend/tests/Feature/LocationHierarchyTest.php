<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Role;
use App\Models\StockBalance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LocationHierarchyTest extends TestCase
{
    use RefreshDatabase;

    public function test_location_prevents_circular_parent_hierarchy(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $parent = Location::factory()->create(['location_type' => 'BUILDING']);
        $child = Location::factory()->create(['parent_id' => $parent->id, 'location_type' => 'ROOM']);

        Sanctum::actingAs($admin);

        // Self-reference
        $this->patchJson("/api/v1/locations/{$parent->id}", ['parent_id' => $parent->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id']);

        // Cycle: parent -> child -> parent
        $this->patchJson("/api/v1/locations/{$parent->id}", ['parent_id' => $child->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id']);
    }

    public function test_location_with_dependencies_cannot_be_soft_deleted(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        Sanctum::actingAs($admin);

        $parent = Location::factory()->create();
        Location::factory()->create(['parent_id' => $parent->id]);
        $this->deleteJson("/api/v1/locations/{$parent->id}")->assertStatus(409);

        $locWithEmployee = Location::factory()->create();
        Employee::factory()->create(['home_location_id' => $locWithEmployee->id]);
        $this->deleteJson("/api/v1/locations/{$locWithEmployee->id}")->assertStatus(409);

        $locWithAsset = Location::factory()->create();
        Asset::factory()->create(['current_location_id' => $locWithAsset->id]);
        $this->deleteJson("/api/v1/locations/{$locWithAsset->id}")->assertStatus(409);

        $locWithStock = Location::factory()->stockLocation()->create();
        StockBalance::factory()->create(['location_id' => $locWithStock->id, 'quantity' => 5]);
        $this->deleteJson("/api/v1/locations/{$locWithStock->id}")->assertStatus(409);
        $this->patchJson("/api/v1/locations/{$locWithStock->id}", ['is_stock_location' => false])->assertStatus(409);
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
