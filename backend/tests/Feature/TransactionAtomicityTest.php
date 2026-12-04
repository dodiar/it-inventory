<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\Role;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Assets\AssetAssignmentService;
use App\Services\Inventory\StockReceiptService;
use App\Services\Inventory\StockTransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class TransactionAtomicityTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_transfer_rolls_back_completely_when_movement_creation_fails(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $locA = Location::factory()->stockLocation()->create();
        $locB = Location::factory()->stockLocation()->create();

        app(StockReceiptService::class)->handle([
            'item_id' => $item->id,
            'to_location_id' => $locA->id,
            'quantity' => 50,
            'movement_no' => 'ROLL-RCV-A',
        ], $staff);

        app(StockReceiptService::class)->handle([
            'item_id' => $item->id,
            'to_location_id' => $locB->id,
            'quantity' => 10,
            'movement_no' => 'ROLL-RCV-B',
        ], $staff);

        StockMovement::creating(function (): void {
            throw new RuntimeException('Simulated DB failure mid-transfer');
        });

        try {
            app(StockTransferService::class)->handle([
                'item_id' => $item->id,
                'from_location_id' => $locA->id,
                'to_location_id' => $locB->id,
                'quantity' => 15,
                'movement_no' => 'ROLL-TRF-01',
            ], $staff);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException) {
            // Expected
        } finally {
            StockMovement::flushEventListeners();
        }

        $this->assertSame('50.000', StockBalance::query()->where('item_id', $item->id)->where('location_id', $locA->id)->value('quantity'));
        $this->assertSame('10.000', StockBalance::query()->where('item_id', $item->id)->where('location_id', $locB->id)->value('quantity'));
        $this->assertDatabaseMissing('stock_movements', ['movement_no' => 'ROLL-TRF-01']);
        $this->assertSame(0, AuditLog::query()->where('action', 'STOCK_TRANSFER')->count());
    }

    public function test_asset_assignment_rolls_back_completely_when_movement_creation_fails(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $asset = Asset::factory()->create(['status' => 'AVAILABLE']);
        $employee = Employee::factory()->create();

        AssetMovement::creating(function (): void {
            throw new RuntimeException('Simulated DB failure mid-assignment');
        });

        try {
            app(AssetAssignmentService::class)->assign([
                'asset_id' => $asset->id,
                'employee_id' => $employee->id,
            ], $staff);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException) {
            // Expected
        } finally {
            AssetMovement::flushEventListeners();
        }

        $this->assertDatabaseCount('asset_assignments', 0);
        $this->assertSame('AVAILABLE', $asset->fresh()->status);
        $this->assertSame(0, AuditLog::query()->where('action', 'ASSET_ASSIGN')->count());
    }

    public function test_full_inventory_lifecycle_reconciliation_matches_across_multiple_locations(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $locA = Location::factory()->stockLocation()->create();
        $locB = Location::factory()->stockLocation()->create();
        $employee = Employee::factory()->create();

        Sanctum::actingAs($staff);

        // 1. RECEIVE 100.500 to locA
        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $locA->id,
            'quantity' => 100.5,
            'movement_no' => 'REC-FULL-01',
        ])->assertStatus(201);

        // 2. RECEIVE 10.000 to locB
        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $locB->id,
            'quantity' => 10,
            'movement_no' => 'REC-FULL-02',
        ])->assertStatus(201);

        // 3. ISSUE 20.250 from locA
        $issueId = $this->postJson('/api/v1/stock-issues', [
            'item_id' => $item->id,
            'from_location_id' => $locA->id,
            'employee_id' => $employee->id,
            'quantity' => 20.25,
            'movement_no' => 'REC-FULL-03',
        ])->assertStatus(201)->json('data.id');

        // 4. TRANSFER 30.000 from locA to locB
        $transferId = $this->postJson('/api/v1/stock-transfers', [
            'item_id' => $item->id,
            'from_location_id' => $locA->id,
            'to_location_id' => $locB->id,
            'quantity' => 30,
            'movement_no' => 'REC-FULL-04',
        ])->assertStatus(201)->json('data.id');

        // 5. ADJUST_IN 5.750 to locA
        $this->postJson('/api/v1/stock-adjustments', [
            'item_id' => $item->id,
            'location_id' => $locA->id,
            'direction' => 'IN',
            'quantity' => 5.75,
            'movement_no' => 'REC-FULL-05',
            'notes' => 'Opname plus',
        ])->assertStatus(201);

        // 6. ADJUST_OUT 4.000 from locB
        $this->postJson('/api/v1/stock-adjustments', [
            'item_id' => $item->id,
            'location_id' => $locB->id,
            'direction' => 'OUT',
            'quantity' => 4,
            'movement_no' => 'REC-FULL-06',
            'notes' => 'Opname minus',
        ])->assertStatus(201);

        // 7. REVERSE ISSUE (+20.250 to locA)
        $this->postJson("/api/v1/stock-movements/{$issueId}/reverse", [
            'reason' => 'Batal issue',
        ])->assertStatus(201);

        // 8. REVERSE TRANSFER (-30.000 from locB, +30.000 to locA)
        $this->postJson("/api/v1/stock-movements/{$transferId}/reverse", [
            'reason' => 'Batal transfer',
        ])->assertStatus(201);

        // Expected: locA = 106.250, locB = 6.000
        $this->getJson("/api/v1/reports/stock-ledger?item_id={$item->id}&location_id={$locA->id}")
            ->assertStatus(200)
            ->assertJsonPath('reconciliation.is_balanced', true)
            ->assertJsonPath('reconciliation.discrepancy', '0.000')
            ->assertJsonPath('reconciliation.ledger_net_quantity', '106.250')
            ->assertJsonPath('reconciliation.current_balance_quantity', '106.250');

        $this->getJson("/api/v1/reports/stock-ledger?item_id={$item->id}&location_id={$locB->id}")
            ->assertStatus(200)
            ->assertJsonPath('reconciliation.is_balanced', true)
            ->assertJsonPath('reconciliation.discrepancy', '0.000')
            ->assertJsonPath('reconciliation.ledger_net_quantity', '6.000')
            ->assertJsonPath('reconciliation.current_balance_quantity', '6.000');
    }

    public function test_report_endpoints_do_not_trigger_n_plus_one_queries(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $warehouse = Location::factory()->stockLocation()->create();

        for ($i = 0; $i < 15; $i++) {
            $qtyItem = Item::factory()->quantity()->create();
            StockBalance::factory()->create([
                'item_id' => $qtyItem->id,
                'location_id' => $warehouse->id,
                'quantity' => 10,
            ]);

            Asset::factory()->create([
                'current_location_id' => $warehouse->id,
                'status' => 'AVAILABLE',
            ]);
        }

        Sanctum::actingAs($staff);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/v1/reports/stock?per_page=15')->assertStatus(200);
        $stockQueryCount = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson('/api/v1/reports/assets?per_page=15')->assertStatus(200);
        $assetQueryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(15, $stockQueryCount);
        $this->assertLessThanOrEqual(15, $assetQueryCount);
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
