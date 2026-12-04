<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssetLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_staff_can_register_serialized_asset_and_creates_register_movement(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->serialized()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $response = $this->postJson('/api/v1/assets', [
            'item_id' => $item->id,
            'current_location_id' => $warehouse->id,
            'asset_tag' => 'IT-LAP-0001',
            'serial_number' => '  SN-001  ',
            'asset_condition' => 'GOOD',
            'acquisition_cost' => 1500.50,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'AVAILABLE')
            ->assertJsonPath('data.serial_number', 'SN-001');

        $assetId = $response->json('data.id');

        $this->assertDatabaseHas('asset_movements', [
            'asset_id' => $assetId,
            'movement_type' => 'REGISTER',
            'to_location_id' => $warehouse->id,
        ]);
    }

    public function test_registering_quantity_item_as_asset_is_rejected(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $quantityItem = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/assets', [
            'item_id' => $quantityItem->id,
            'current_location_id' => $warehouse->id,
            'asset_tag' => 'IT-QTY-001',
        ])->assertStatus(409);
    }

    public function test_duplicate_asset_tag_and_serial_rejected_while_multiple_null_serials_allowed(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->serialized()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/assets', [
            'item_id' => $item->id,
            'current_location_id' => $warehouse->id,
            'asset_tag' => 'TAG-001',
            'serial_number' => 'SN-DUP',
        ])->assertStatus(201);

        // Duplicate asset_tag
        $this->postJson('/api/v1/assets', [
            'item_id' => $item->id,
            'current_location_id' => $warehouse->id,
            'asset_tag' => 'TAG-001',
            'serial_number' => 'SN-OTHER',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['asset_tag']);

        // Duplicate serial_number on same item
        $this->postJson('/api/v1/assets', [
            'item_id' => $item->id,
            'current_location_id' => $warehouse->id,
            'asset_tag' => 'TAG-002',
            'serial_number' => 'SN-DUP',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['serial_number']);

        // Multiple NULL serials allowed
        $this->postJson('/api/v1/assets', [
            'item_id' => $item->id,
            'current_location_id' => $warehouse->id,
            'asset_tag' => 'TAG-003',
            'serial_number' => null,
        ])->assertStatus(201);

        $this->postJson('/api/v1/assets', [
            'item_id' => $item->id,
            'current_location_id' => $warehouse->id,
            'asset_tag' => 'TAG-004',
            'serial_number' => '',
        ])->assertStatus(201);
    }

    public function test_patch_asset_does_not_overwrite_status_or_location_directly(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $warehouse = Location::factory()->stockLocation()->create();
        $otherLocation = Location::factory()->create();
        $asset = Asset::factory()->create([
            'current_location_id' => $warehouse->id,
            'status' => 'AVAILABLE',
        ]);

        Sanctum::actingAs($staff);

        $this->patchJson("/api/v1/assets/{$asset->id}", [
            'notes' => 'Updated notes',
            'status' => 'RETIRED',
            'current_location_id' => $otherLocation->id,
        ])->assertStatus(200)
            ->assertJsonPath('data.notes', 'Updated notes')
            ->assertJsonPath('data.status', 'AVAILABLE')
            ->assertJsonPath('data.current_location_id', $warehouse->id);
    }

    public function test_assign_return_and_reassign_lifecycle_with_double_assign_protection(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $warehouse = Location::factory()->stockLocation()->create();
        $office = Location::factory()->create(['location_type' => 'ROOM']);
        $employeeOne = Employee::factory()->create(['home_location_id' => $office->id]);
        $employeeTwo = Employee::factory()->create(['home_location_id' => $office->id]);
        $asset = Asset::factory()->create([
            'current_location_id' => $warehouse->id,
            'status' => 'AVAILABLE',
        ]);

        Sanctum::actingAs($staff);

        // Assign to employeeOne
        $assignRes = $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $asset->id,
            'employee_id' => $employeeOne->id,
            'issue_condition' => 'GOOD',
            'handover_ref' => 'BA-001',
        ])->assertStatus(201);

        $assignmentId = $assignRes->json('data.id');
        $this->assertSame('IN_USE', $asset->fresh()->status);
        $this->assertSame($office->id, $asset->fresh()->current_location_id);

        // Double active assign blocked
        $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $asset->id,
            'employee_id' => $employeeTwo->id,
        ])->assertStatus(409);

        // Return to warehouse
        $this->postJson("/api/v1/asset-assignments/{$assignmentId}/return", [
            'to_location_id' => $warehouse->id,
            'return_condition' => 'FAIR',
            'notes' => 'Returned in fair condition',
        ])->assertStatus(200)
            ->assertJsonPath('data.return_condition', 'FAIR');

        $this->assertSame('AVAILABLE', $asset->fresh()->status);
        $this->assertSame('FAIR', $asset->fresh()->asset_condition);
        $this->assertSame($warehouse->id, $asset->fresh()->current_location_id);

        // Re-assign to employeeTwo succeeds
        $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $asset->id,
            'employee_id' => $employeeTwo->id,
        ])->assertStatus(201);

        $this->getJson("/api/v1/assets/{$asset->id}/movements")
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_assigning_non_available_asset_is_rejected_with_409(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $employee = Employee::factory()->create();

        Sanctum::actingAs($staff);

        foreach (['MAINTENANCE', 'LOST', 'RETIRED'] as $status) {
            $asset = Asset::factory()->create(['status' => $status]);
            $this->postJson('/api/v1/asset-assignments', [
                'asset_id' => $asset->id,
                'employee_id' => $employee->id,
            ])->assertStatus(409);
        }
    }

    public function test_transfer_asset_updates_location_and_records_movement(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $locA = Location::factory()->create();
        $locB = Location::factory()->create();
        $asset = Asset::factory()->create(['current_location_id' => $locA->id, 'status' => 'AVAILABLE']);

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/asset-transfers', [
            'asset_id' => $asset->id,
            'to_location_id' => $locB->id,
            'reference_no' => 'TRF-001',
        ])->assertStatus(201)
            ->assertJsonPath('data.movement_type', 'TRANSFER')
            ->assertJsonPath('data.from_location_id', $locA->id)
            ->assertJsonPath('data.to_location_id', $locB->id);

        $this->assertSame($locB->id, $asset->fresh()->current_location_id);
    }

    public function test_admin_can_soft_delete_unused_asset_only_and_used_asset_is_blocked(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $item = Item::factory()->serialized()->create();
        $warehouse = Location::factory()->stockLocation()->create();
        $employee = Employee::factory()->create();

        Sanctum::actingAs($admin);

        // Register unused asset -> can soft delete and restore
        $unusedId = $this->postJson('/api/v1/assets', [
            'item_id' => $item->id,
            'current_location_id' => $warehouse->id,
            'asset_tag' => 'TAG-UNUSED-01',
        ])->assertStatus(201)->json('data.id');

        $this->deleteJson("/api/v1/assets/{$unusedId}")->assertStatus(200);
        $this->assertSoftDeleted('assets', ['id' => $unusedId]);
        $this->getJson('/api/v1/assets/trash')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/assets/{$unusedId}/restore")->assertStatus(200);

        // Used asset (assigned then returned) cannot be soft deleted
        $assignId = $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $unusedId,
            'employee_id' => $employee->id,
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/asset-assignments/{$assignId}/return", [
            'to_location_id' => $warehouse->id,
            'return_condition' => 'GOOD',
        ])->assertStatus(200);

        $this->deleteJson("/api/v1/assets/{$unusedId}")->assertStatus(409);
    }

    public function test_viewer_cannot_mutate_assets_and_assignments_have_no_delete_endpoint(): void
    {
        $viewer = $this->createUserWithRole('VIEWER');
        $asset = Asset::factory()->create();

        Sanctum::actingAs($viewer);

        $this->getJson('/api/v1/assets')->assertStatus(200);
        $this->getJson('/api/v1/asset-assignments')->assertStatus(200);

        $this->postJson('/api/v1/assets', [])->assertStatus(403);
        $this->postJson('/api/v1/asset-assignments', [])->assertStatus(403);
        $this->postJson('/api/v1/asset-transfers', [])->assertStatus(403);
        $this->deleteJson("/api/v1/assets/{$asset->id}")->assertStatus(403);

        $this->deleteJson('/api/v1/asset-assignments/1')->assertStatus(405);
    }

    public function test_double_return_and_invalid_returned_at_are_rejected(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $warehouse = Location::factory()->stockLocation()->create();
        $employee = Employee::factory()->create();
        $asset = Asset::factory()->create(['current_location_id' => $warehouse->id, 'status' => 'AVAILABLE']);

        Sanctum::actingAs($staff);

        $issuedAt = now()->subDay()->toISOString();
        $assignId = $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $asset->id,
            'employee_id' => $employee->id,
            'issued_at' => $issuedAt,
        ])->assertStatus(201)->json('data.id');

        // returned_at < issued_at -> 422
        $this->postJson("/api/v1/asset-assignments/{$assignId}/return", [
            'to_location_id' => $warehouse->id,
            'return_condition' => 'GOOD',
            'returned_at' => now()->subDays(2)->toISOString(),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['returned_at']);

        // Valid return
        $this->postJson("/api/v1/asset-assignments/{$assignId}/return", [
            'to_location_id' => $warehouse->id,
            'return_condition' => 'GOOD',
        ])->assertStatus(200);

        // Double return -> 409
        $this->postJson("/api/v1/asset-assignments/{$assignId}/return", [
            'to_location_id' => $warehouse->id,
            'return_condition' => 'GOOD',
        ])->assertStatus(409);
    }

    public function test_assign_to_inactive_employee_and_update_retired_asset_are_rejected(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $inactiveEmployee = Employee::factory()->create(['is_active' => false]);
        $availableAsset = Asset::factory()->create(['status' => 'AVAILABLE']);
        $retiredAsset = Asset::factory()->create(['status' => 'RETIRED']);

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $availableAsset->id,
            'employee_id' => $inactiveEmployee->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['employee_id']);

        $this->patchJson("/api/v1/assets/{$retiredAsset->id}", [
            'notes' => 'Should fail',
        ])->assertStatus(409);
    }

    public function test_transfer_to_same_location_or_invalid_status_is_rejected_with_409(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $locA = Location::factory()->create();
        $locB = Location::factory()->create();

        Sanctum::actingAs($staff);

        $availableAsset = Asset::factory()->create(['current_location_id' => $locA->id, 'status' => 'AVAILABLE']);
        $this->postJson('/api/v1/asset-transfers', [
            'asset_id' => $availableAsset->id,
            'to_location_id' => $locA->id,
        ])->assertStatus(409);

        foreach (['RETIRED', 'LOST', 'MAINTENANCE'] as $status) {
            $asset = Asset::factory()->create(['current_location_id' => $locA->id, 'status' => $status]);
            $this->postJson('/api/v1/asset-transfers', [
                'asset_id' => $asset->id,
                'to_location_id' => $locB->id,
            ])->assertStatus(409);
        }
    }

    public function test_asset_filters_active_assignment_in_show_and_it_staff_delete_restrictions(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->serialized()->create();
        $loc = Location::factory()->stockLocation()->create();
        $employee = Employee::factory()->create();

        $asset = Asset::factory()->create([
            'item_id' => $item->id,
            'current_location_id' => $loc->id,
            'asset_tag' => 'FILTER-TAG-01',
            'status' => 'AVAILABLE',
            'asset_condition' => 'GOOD',
        ]);

        Sanctum::actingAs($staff);

        $this->getJson("/api/v1/assets?search=FILTER-TAG&status=AVAILABLE&asset_condition=GOOD&item_id={$item->id}&current_location_id={$loc->id}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        // Assign and verify show() includes active_assignment + active_only filter
        $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $asset->id,
            'employee_id' => $employee->id,
        ])->assertStatus(201);

        $this->getJson("/api/v1/assets/{$asset->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.active_assignment.employee_id', $employee->id);

        $this->getJson('/api/v1/asset-assignments?active_only=1')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/asset-assignments?active_only=0')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        // IT_STAFF cannot delete, view trash, or restore assets
        $trashedAsset = Asset::factory()->create();
        $trashedAsset->delete();

        $this->deleteJson("/api/v1/assets/{$asset->id}")->assertStatus(403);
        $this->getJson('/api/v1/assets/trash')->assertStatus(403);
        $this->postJson("/api/v1/assets/{$trashedAsset->id}/restore")->assertStatus(403);
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
