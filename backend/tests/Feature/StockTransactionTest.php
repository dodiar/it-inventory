<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\Role;
use App\Models\StockBalance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StockTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_staff_can_receive_quantity_stock(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $response = $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 50.250,
            'reference_no' => 'PO-001',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.movement_type', 'RECEIVE')
            ->assertJsonPath('data.quantity', '50.250');

        $this->assertDatabaseHas('stock_balances', [
            'item_id' => $item->id,
            'location_id' => $warehouse->id,
            'quantity' => '50.250',
        ]);
    }

    public function test_issue_reduces_stock_balance_and_creates_movement(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 100,
        ])->assertStatus(201);

        $this->postJson('/api/v1/stock-issues', [
            'item_id' => $item->id,
            'from_location_id' => $warehouse->id,
            'quantity' => 30.500,
        ])->assertStatus(201)
            ->assertJsonPath('data.movement_type', 'ISSUE');

        $balance = StockBalance::query()
            ->where('item_id', $item->id)
            ->where('location_id', $warehouse->id)
            ->firstOrFail();

        $this->assertSame('69.500', (string) $balance->quantity);
    }

    public function test_issue_exceeding_balance_is_rejected_with_409_and_balance_unchanged(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 10,
        ])->assertStatus(201);

        $this->postJson('/api/v1/stock-issues', [
            'item_id' => $item->id,
            'from_location_id' => $warehouse->id,
            'quantity' => 15,
        ])->assertStatus(409);

        $this->assertDatabaseHas('stock_balances', [
            'item_id' => $item->id,
            'location_id' => $warehouse->id,
            'quantity' => '10.000',
        ]);
    }

    public function test_transfer_is_atomic_and_preserves_total_stock(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $warehouseA = Location::factory()->stockLocation()->create();
        $warehouseB = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $warehouseA->id,
            'quantity' => 40,
        ])->assertStatus(201);

        $this->postJson('/api/v1/stock-transfers', [
            'item_id' => $item->id,
            'from_location_id' => $warehouseA->id,
            'to_location_id' => $warehouseB->id,
            'quantity' => 12.500,
        ])->assertStatus(201)
            ->assertJsonPath('data.movement_type', 'TRANSFER');

        $this->assertDatabaseHas('stock_balances', [
            'item_id' => $item->id,
            'location_id' => $warehouseA->id,
            'quantity' => '27.500',
        ]);
        $this->assertDatabaseHas('stock_balances', [
            'item_id' => $item->id,
            'location_id' => $warehouseB->id,
            'quantity' => '12.500',
        ]);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_transfer_to_same_location_is_rejected_with_422(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/stock-transfers', [
            'item_id' => $item->id,
            'from_location_id' => $warehouse->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 5,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['to_location_id']);
    }

    public function test_serialized_item_and_non_stock_location_are_rejected(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $serializedItem = Item::factory()->serialized()->create();
        $quantityItem = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();
        $room = Location::factory()->create(['location_type' => 'ROOM', 'is_stock_location' => false]);

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $serializedItem->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 1,
        ])->assertStatus(409);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $quantityItem->id,
            'to_location_id' => $room->id,
            'quantity' => 5,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['to_location_id']);
    }

    public function test_duplicate_movement_no_is_rejected_with_422(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 5,
            'movement_no' => 'SM-UNIQ-001',
        ])->assertStatus(201);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 5,
            'movement_no' => 'SM-UNIQ-001',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['movement_no']);
    }

    public function test_adjustment_and_reversal_with_double_reversal_protection(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $receiptId = $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 20,
        ])->assertStatus(201)->json('data.id');

        $this->postJson('/api/v1/stock-adjustments', [
            'item_id' => $item->id,
            'location_id' => $warehouse->id,
            'direction' => 'IN',
            'quantity' => 5,
            'notes' => 'Stock opname surplus',
        ])->assertStatus(201);

        $this->assertDatabaseHas('stock_balances', [
            'item_id' => $item->id,
            'location_id' => $warehouse->id,
            'quantity' => '25.000',
        ]);

        // Reverse original receipt
        $this->postJson("/api/v1/stock-movements/{$receiptId}/reverse", [
            'reason' => 'Input ganda',
        ])->assertStatus(201)
            ->assertJsonPath('data.reversal_of_movement_id', $receiptId);

        $this->assertDatabaseHas('stock_balances', [
            'item_id' => $item->id,
            'location_id' => $warehouse->id,
            'quantity' => '5.000',
        ]);

        // Double reversal blocked
        $this->postJson("/api/v1/stock-movements/{$receiptId}/reverse", [
            'reason' => 'Coba ulang',
        ])->assertStatus(409);
    }

    public function test_viewer_cannot_mutate_stock_and_delete_endpoints_do_not_exist(): void
    {
        $viewer = $this->createUserWithRole('VIEWER');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($viewer);

        $this->getJson('/api/v1/stock-balances')->assertStatus(200);
        $this->getJson('/api/v1/stock-movements')->assertStatus(200);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 1,
        ])->assertStatus(403);

        $this->deleteJson('/api/v1/stock-balances/1')->assertStatus(404);
        $this->deleteJson('/api/v1/stock-movements/1')->assertStatus(405);
    }

    public function test_reverse_transfer_and_issue_and_block_reverse_when_insufficient_or_already_reversal(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create(['min_stock' => 10]);
        $warehouseA = Location::factory()->stockLocation()->create();
        $warehouseB = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($staff);

        $receiptId = $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $warehouseA->id,
            'quantity' => 30,
        ])->assertStatus(201)->json('data.id');

        $transferId = $this->postJson('/api/v1/stock-transfers', [
            'item_id' => $item->id,
            'from_location_id' => $warehouseA->id,
            'to_location_id' => $warehouseB->id,
            'quantity' => 20,
        ])->assertStatus(201)->json('data.id');

        // Reversing original receipt fails 409 because 20 was already transferred out (only 10 left in A)
        $this->postJson("/api/v1/stock-movements/{$receiptId}/reverse", [
            'reason' => 'Stok sudah dipakai',
        ])->assertStatus(409);

        // Reverse transfer succeeds and restores 30 in A, 0 in B
        $reversalTransferId = $this->postJson("/api/v1/stock-movements/{$transferId}/reverse", [
            'reason' => 'Salah gudang',
        ])->assertStatus(201)->json('data.id');

        $this->assertDatabaseHas('stock_balances', [
            'item_id' => $item->id,
            'location_id' => $warehouseA->id,
            'quantity' => '30.000',
            'min_quantity' => '10.000',
        ]);
        $this->assertDatabaseHas('stock_balances', [
            'item_id' => $item->id,
            'location_id' => $warehouseB->id,
            'quantity' => '0.000',
        ]);

        // Reversing a reversal movement is blocked 409
        $this->postJson("/api/v1/stock-movements/{$reversalTransferId}/reverse", [
            'reason' => 'Coba balik reversal',
        ])->assertStatus(409);

        // Issue & reverse issue
        $issueId = $this->postJson('/api/v1/stock-issues', [
            'item_id' => $item->id,
            'from_location_id' => $warehouseA->id,
            'quantity' => 5,
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/stock-movements/{$issueId}/reverse", [
            'reason' => 'Batal keluar',
        ])->assertStatus(201);

        $this->assertDatabaseHas('stock_balances', [
            'item_id' => $item->id,
            'location_id' => $warehouseA->id,
            'quantity' => '30.000',
        ]);
    }

    public function test_issue_to_inactive_employee_is_rejected_with_422_and_filters_work(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create(['sku' => 'SKU-FLT-01', 'min_stock' => 20]);
        $warehouse = Location::factory()->stockLocation()->create();
        $inactiveEmployee = Employee::factory()->create(['is_active' => false]);

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 10,
            'occurred_at' => now()->toDateTimeString(),
        ])->assertStatus(201);

        $this->postJson('/api/v1/stock-issues', [
            'item_id' => $item->id,
            'from_location_id' => $warehouse->id,
            'employee_id' => $inactiveEmployee->id,
            'quantity' => 2,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['employee_id']);

        $this->getJson('/api/v1/stock-balances?only_positive=1&below_min=1&sku=SKU-FLT')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $today = now()->toDateString();
        $this->getJson("/api/v1/stock-movements?location_id={$warehouse->id}&movement_type=RECEIVE&date_from={$today}&date_to={$today}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
