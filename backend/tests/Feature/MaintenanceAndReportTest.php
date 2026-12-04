<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MaintenanceAndReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_maintenance_ticket_sets_asset_to_maintenance_and_records_movement(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $warehouse = Location::factory()->stockLocation()->create();
        $asset = Asset::factory()->create([
            'current_location_id' => $warehouse->id,
            'status' => 'AVAILABLE',
        ]);

        Sanctum::actingAs($staff);

        $res = $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $asset->id,
            'issue_description' => 'Baterai tidak mengisi daya',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'OPEN');

        $ticketNo = $res->json('data.ticket_no');
        $this->assertNotEmpty($ticketNo);
        $this->assertSame('MAINTENANCE', $asset->fresh()->status);

        $this->assertDatabaseHas('asset_movements', [
            'asset_id' => $asset->id,
            'movement_type' => 'MAINTENANCE_OUT',
            'reference_no' => $ticketNo,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'MAINTENANCE_OPEN',
            'entity_type' => 'maintenance_tickets',
            'entity_id' => $res->json('data.id'),
        ]);
    }

    public function test_cannot_open_maintenance_on_assigned_or_retired_asset(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $employee = Employee::factory()->create();
        $availableAsset = Asset::factory()->create(['status' => 'AVAILABLE']);
        $retiredAsset = Asset::factory()->create(['status' => 'RETIRED']);

        Sanctum::actingAs($staff);

        // Assign first
        $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $availableAsset->id,
            'employee_id' => $employee->id,
        ])->assertStatus(201);

        $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $availableAsset->id,
            'issue_description' => 'Sedang dipakai pegawai',
        ])->assertStatus(409);

        $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $retiredAsset->id,
            'issue_description' => 'Sudah retired',
        ])->assertStatus(409);
    }

    public function test_resolve_and_cancel_maintenance_returns_asset_to_available_and_blocks_further_updates(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $warehouse = Location::factory()->stockLocation()->create();
        $assetA = Asset::factory()->create(['current_location_id' => $warehouse->id, 'status' => 'AVAILABLE', 'asset_condition' => 'FAIR']);
        $assetB = Asset::factory()->create(['current_location_id' => $warehouse->id, 'status' => 'AVAILABLE']);

        Sanctum::actingAs($staff);

        $ticketA = $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $assetA->id,
            'issue_description' => 'SSD rusak',
        ])->assertStatus(201)->json('data.id');

        // OPEN -> IN_PROGRESS -> RESOLVED
        $this->patchJson("/api/v1/maintenance-tickets/{$ticketA}", [
            'status' => 'IN_PROGRESS',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'IN_PROGRESS');

        $this->patchJson("/api/v1/maintenance-tickets/{$ticketA}", [
            'status' => 'RESOLVED',
            'cost' => 450000,
            'resolution_note' => 'Ganti SSD baru',
            'asset_condition' => 'GOOD',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'RESOLVED');

        $this->assertSame('AVAILABLE', $assetA->fresh()->status);
        $this->assertSame('GOOD', $assetA->fresh()->asset_condition);

        // Further update blocked with 409
        $this->patchJson("/api/v1/maintenance-tickets/{$ticketA}", [
            'resolution_note' => 'Edit ulang',
        ])->assertStatus(409);

        // Cancel flow
        $ticketB = $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $assetB->id,
            'issue_description' => 'False alarm',
        ])->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/maintenance-tickets/{$ticketB}", [
            'status' => 'CANCELLED',
            'resolution_note' => 'Tidak jadi diperbaiki',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'CANCELLED');

        $this->assertSame('AVAILABLE', $assetB->fresh()->status);
    }

    public function test_limited_soft_delete_only_allows_unprocessed_open_ticket(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $assetOpen = Asset::factory()->create(['status' => 'AVAILABLE']);
        $assetStarted = Asset::factory()->create(['status' => 'AVAILABLE']);

        Sanctum::actingAs($admin);

        // Unprocessed OPEN ticket can be soft deleted and restored
        $openId = $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $assetOpen->id,
            'issue_description' => 'Salah input aset',
        ])->assertStatus(201)->json('data.id');

        $this->deleteJson("/api/v1/maintenance-tickets/{$openId}")->assertStatus(200);
        $this->assertSoftDeleted('maintenance_tickets', ['id' => $openId]);
        $this->assertSame('AVAILABLE', $assetOpen->fresh()->status);

        $this->getJson('/api/v1/maintenance-tickets/trash')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/maintenance-tickets/{$openId}/restore")->assertStatus(200);
        $this->assertSame('MAINTENANCE', $assetOpen->fresh()->status);

        // Started ticket cannot be soft deleted -> 409
        $startedId = $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $assetStarted->id,
            'issue_description' => 'Layar berkedip',
        ])->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/maintenance-tickets/{$startedId}", [
            'status' => 'IN_PROGRESS',
        ])->assertStatus(200);

        $this->deleteJson("/api/v1/maintenance-tickets/{$startedId}")->assertStatus(409);
    }

    public function test_retire_asset_updates_status_to_retired_and_blocks_double_retirement(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $staff = $this->createUserWithRole('IT_STAFF');
        $warehouse = Location::factory()->stockLocation()->create();
        $asset = Asset::factory()->create(['current_location_id' => $warehouse->id, 'status' => 'AVAILABLE']);

        Sanctum::actingAs($admin);

        // Approver non-ADMIN rejected (422)
        $this->postJson('/api/v1/asset-retirements', [
            'asset_id' => $asset->id,
            'approved_by_user_id' => $staff->id,
            'retirement_type' => 'SCRAPPED',
            'reason' => 'Rusak berat',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['approved_by_user_id']);

        // Valid retirement
        $retRes = $this->postJson('/api/v1/asset-retirements', [
            'asset_id' => $asset->id,
            'approved_by_user_id' => $admin->id,
            'retirement_type' => 'SCRAPPED',
            'reason' => 'Mainboard rusak total',
            'reference_no' => 'BA-RET-001',
        ])->assertStatus(201)
            ->assertJsonPath('data.retirement_type', 'SCRAPPED');

        $this->assertSame('RETIRED', $asset->fresh()->status);

        $this->assertDatabaseHas('asset_movements', [
            'asset_id' => $asset->id,
            'movement_type' => 'RETIRE',
            'to_location_id' => null,
            'reference_no' => 'BA-RET-001',
        ]);

        // Double retirement -> 409
        $this->postJson('/api/v1/asset-retirements', [
            'asset_id' => $asset->id,
            'approved_by_user_id' => $admin->id,
            'retirement_type' => 'DISPOSED',
            'reason' => 'Duplikat',
        ])->assertStatus(409);

        // Immutable check (no PATCH/DELETE endpoints)
        $retId = $retRes->json('data.id');
        $this->patchJson("/api/v1/asset-retirements/{$retId}", [])->assertStatus(405);
        $this->deleteJson("/api/v1/asset-retirements/{$retId}")->assertStatus(405);
    }

    public function test_cannot_retire_asset_with_active_assignment_or_open_maintenance(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $employee = Employee::factory()->create();
        $assignedAsset = Asset::factory()->create(['status' => 'AVAILABLE']);
        $maintainedAsset = Asset::factory()->create(['status' => 'AVAILABLE']);

        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $assignedAsset->id,
            'employee_id' => $employee->id,
        ])->assertStatus(201);

        $this->postJson('/api/v1/asset-retirements', [
            'asset_id' => $assignedAsset->id,
            'approved_by_user_id' => $admin->id,
            'retirement_type' => 'LOST',
            'reason' => 'Masih dipegang pegawai',
        ])->assertStatus(409);

        $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $maintainedAsset->id,
            'issue_description' => 'Dalam perbaikan',
        ])->assertStatus(201);

        $this->postJson('/api/v1/asset-retirements', [
            'asset_id' => $maintainedAsset->id,
            'approved_by_user_id' => $admin->id,
            'retirement_type' => 'SCRAPPED',
            'reason' => 'Masih maintenance',
        ])->assertStatus(409);
    }

    public function test_retired_asset_cannot_be_assigned_or_maintained(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $employee = Employee::factory()->create();
        $asset = Asset::factory()->create(['status' => 'AVAILABLE']);

        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/asset-retirements', [
            'asset_id' => $asset->id,
            'approved_by_user_id' => $admin->id,
            'retirement_type' => 'DISPOSED',
            'reason' => 'Habis umur ekonomis',
        ])->assertStatus(201);

        $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $asset->id,
            'employee_id' => $employee->id,
        ])->assertStatus(409);

        $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $asset->id,
            'issue_description' => 'Coba maintenance',
        ])->assertStatus(409);
    }

    public function test_only_admin_can_read_audit_logs_and_no_sensitive_fields_exposed(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $staff = $this->createUserWithRole('IT_STAFF');
        $viewer = $this->createUserWithRole('VIEWER');

        Sanctum::actingAs($admin);
        $this->postJson('/api/v1/users', [
            'role_id' => $staff->role_id,
            'name' => 'Audit Check User',
            'email' => 'audit-check@example.com',
            'password' => 'SecretPass123!',
        ])->assertStatus(201);

        $log = AuditLog::query()->latest('id')->firstOrFail();

        Sanctum::actingAs($staff);
        $this->getJson('/api/v1/audit-logs')->assertStatus(403);
        $this->getJson("/api/v1/audit-logs/{$log->id}")->assertStatus(403);

        Sanctum::actingAs($viewer);
        $this->getJson('/api/v1/audit-logs')->assertStatus(403);

        Sanctum::actingAs($admin);
        $res = $this->getJson('/api/v1/audit-logs?action=CREATE&entity_type=users')
            ->assertStatus(200);

        $jsonBody = json_encode($res->json());
        $this->assertStringNotContainsString('SecretPass123!', (string) $jsonBody);
        $this->assertStringNotContainsString('remember_token', (string) $jsonBody);
        $this->assertArrayNotHasKey('password', $res->json('data.0.after_data') ?? []);

        $this->deleteJson("/api/v1/audit-logs/{$log->id}")->assertStatus(405);
    }

    public function test_reports_remain_accurate_when_master_item_or_location_is_soft_deleted(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $qtyItem = Item::factory()->quantity()->create(['sku' => 'SKU-TRASH-01', 'name' => 'Kabel LAN']);
        $serItem = Item::factory()->serialized()->create(['sku' => 'SKU-TRASH-02', 'name' => 'Switch 24P']);
        $warehouse = Location::factory()->stockLocation()->create(['name' => 'Gudang Lama']);
        $employee = Employee::factory()->create(['home_location_id' => $warehouse->id]);

        Sanctum::actingAs($admin);

        // Create stock balance and asset
        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $qtyItem->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 10,
            'movement_no' => 'RCV-REP-001',
        ])->assertStatus(201);

        $assetId = $this->postJson('/api/v1/assets', [
            'item_id' => $serItem->id,
            'current_location_id' => $warehouse->id,
            'asset_tag' => 'AST-REP-001',
        ])->assertStatus(201)->json('data.id');

        $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $assetId,
            'employee_id' => $employee->id,
        ])->assertStatus(201);

        // Soft delete masters directly (simulating archived master data)
        $qtyItem->delete();
        $serItem->delete();
        $warehouse->delete();
        $employee->delete();

        $this->getJson('/api/v1/reports/stock')
            ->assertStatus(200)
            ->assertJsonPath('data.0.item.sku', 'SKU-TRASH-01')
            ->assertJsonPath('data.0.location.name', 'Gudang Lama');

        $this->getJson('/api/v1/reports/assets')
            ->assertStatus(200)
            ->assertJsonPath('data.0.item.sku', 'SKU-TRASH-02')
            ->assertJsonPath('data.0.active_assignment.employee.id', $employee->id);

        $this->getJson("/api/v1/reports/asset-history/{$assetId}")
            ->assertStatus(200)
            ->assertJsonPath('data.asset.asset_tag', 'AST-REP-001')
            ->assertJsonCount(1, 'data.assignments')
            ->assertJsonCount(2, 'data.movements');
    }

    public function test_stock_ledger_reconciliation_matches_stock_balance(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $locA = Location::factory()->stockLocation()->create();
        $locB = Location::factory()->stockLocation()->create();
        $employee = Employee::factory()->create();

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $item->id,
            'to_location_id' => $locA->id,
            'quantity' => 20,
            'movement_no' => 'LEDGER-01',
        ])->assertStatus(201);

        $this->postJson('/api/v1/stock-issues', [
            'item_id' => $item->id,
            'from_location_id' => $locA->id,
            'employee_id' => $employee->id,
            'quantity' => 5,
            'movement_no' => 'LEDGER-02',
        ])->assertStatus(201);

        $this->postJson('/api/v1/stock-transfers', [
            'item_id' => $item->id,
            'from_location_id' => $locA->id,
            'to_location_id' => $locB->id,
            'quantity' => 4,
            'movement_no' => 'LEDGER-03',
        ])->assertStatus(201);

        // Net at locA: +20 -5 -4 = 11.000
        $this->getJson("/api/v1/reports/stock-ledger?item_id={$item->id}&location_id={$locA->id}")
            ->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('reconciliation.ledger_net_quantity', '11.000')
            ->assertJsonPath('reconciliation.current_balance_quantity', '11.000')
            ->assertJsonPath('reconciliation.is_balanced', true);
    }

    public function test_reports_support_csv_export(): void
    {
        $viewer = $this->createUserWithRole('VIEWER');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();
        Asset::factory()->create(['current_location_id' => $warehouse->id]);

        Sanctum::actingAs($viewer);

        $stockCsv = $this->get('/api/v1/reports/stock?format=csv');
        $stockCsv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $stockCsv->headers->get('Content-Type'));

        $assetsCsv = $this->get('/api/v1/reports/assets?format=csv');
        $assetsCsv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $assetsCsv->headers->get('Content-Type'));
    }

    public function test_viewer_can_read_reports_and_maintenance_but_cannot_mutate(): void
    {
        $viewer = $this->createUserWithRole('VIEWER');
        $asset = Asset::factory()->create();

        Sanctum::actingAs($viewer);

        $this->getJson('/api/v1/maintenance-tickets')->assertStatus(200);
        $this->getJson('/api/v1/asset-retirements')->assertStatus(200);
        $this->getJson('/api/v1/reports/stock')->assertStatus(200);
        $this->getJson('/api/v1/reports/assets')->assertStatus(200);
        $this->getJson("/api/v1/reports/asset-history/{$asset->id}")->assertStatus(200);
        $this->getJson('/api/v1/reports/stock-ledger')->assertStatus(200);

        $this->postJson('/api/v1/maintenance-tickets', [])->assertStatus(403);
        $this->postJson('/api/v1/asset-retirements', [])->assertStatus(403);
        $this->getJson('/api/v1/audit-logs')->assertStatus(403);
    }

    public function test_invalid_date_filters_return_422_and_maintenance_timestamps_and_ticket_no_validated(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $assetA = Asset::factory()->create(['status' => 'AVAILABLE']);
        $assetB = Asset::factory()->create(['status' => 'AVAILABLE']);

        Sanctum::actingAs($admin);

        // Invalid date_from / date_to -> 422
        $this->getJson('/api/v1/audit-logs?date_from=invalid-date')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date_from']);

        $this->getJson('/api/v1/reports/stock-ledger?date_from=2026-12-10&date_to=2026-12-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date_to']);

        // Duplicate ticket_no -> 422
        $reportedAt = now();
        $ticketId = $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $assetA->id,
            'ticket_no' => 'MT-UNIQ-001',
            'issue_description' => 'Port HDMI rusak',
            'reported_at' => $reportedAt->toISOString(),
        ])->assertStatus(201)->json('data.id');

        $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $assetB->id,
            'ticket_no' => '  MT-UNIQ-001  ',
            'issue_description' => 'Duplikat ticket no',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['ticket_no']);

        // started_at < reported_at -> 422
        $this->patchJson("/api/v1/maintenance-tickets/{$ticketId}", [
            'status' => 'IN_PROGRESS',
            'started_at' => $reportedAt->copy()->subHour()->toISOString(),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['started_at']);

        // resolved_at < reported_at -> 422
        $this->patchJson("/api/v1/maintenance-tickets/{$ticketId}", [
            'status' => 'RESOLVED',
            'resolved_at' => $reportedAt->copy()->subHour()->toISOString(),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['resolved_at']);
    }

    public function test_it_staff_rbac_restrictions_and_report_filters_with_csv_sanitization(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $staff = $this->createUserWithRole('IT_STAFF');
        $employee = Employee::factory()->create();

        $lowItem = Item::factory()->quantity()->create(['min_stock' => 10, 'name' => '=HYPERLINK("http://evil.example")']);
        $okItem = Item::factory()->quantity()->create(['min_stock' => 2]);
        $warehouse = Location::factory()->stockLocation()->create();

        $serItem = Item::factory()->serialized()->create();
        $inUseAsset = Asset::factory()->create(['item_id' => $serItem->id, 'current_location_id' => $warehouse->id, 'status' => 'AVAILABLE']);
        $availAsset = Asset::factory()->create(['item_id' => $serItem->id, 'current_location_id' => $warehouse->id, 'status' => 'AVAILABLE']);

        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $lowItem->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 5,
            'movement_no' => 'CSV-001',
        ])->assertStatus(201);

        $this->postJson('/api/v1/stock-receipts', [
            'item_id' => $okItem->id,
            'to_location_id' => $warehouse->id,
            'quantity' => 20,
            'movement_no' => 'CSV-002',
        ])->assertStatus(201);

        // Adjust +5 then reverse (-5) to test ledger reconciliation with adjustment & reversal
        $adjId = $this->postJson('/api/v1/stock-adjustments', [
            'item_id' => $okItem->id,
            'location_id' => $warehouse->id,
            'direction' => 'IN',
            'quantity' => 5,
            'movement_no' => 'CSV-003',
            'notes' => 'Stok opname tambah',
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/stock-movements/{$adjId}/reverse", [
            'reason' => 'Koreksi opname',
        ])->assertStatus(201);

        $this->getJson("/api/v1/reports/stock-ledger?item_id={$okItem->id}&location_id={$warehouse->id}")
            ->assertStatus(200)
            ->assertJsonPath('reconciliation.scope', 'all_time')
            ->assertJsonPath('reconciliation.current_balance_quantity', '20.000')
            ->assertJsonPath('reconciliation.is_balanced', true);

        $this->get("/api/v1/reports/stock-ledger?item_id={$okItem->id}&location_id={$warehouse->id}&format=csv")
            ->assertStatus(200);

        // below_min=1 filter
        $this->getJson('/api/v1/reports/stock?below_min=1')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.item_id', $lowItem->id);

        // CSV formula injection sanitized with leading single quote
        $csvResponse = $this->get('/api/v1/reports/stock?format=csv');
        $csvResponse->assertStatus(200);
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csvContent);

        // Asset report filters & summary
        $this->postJson('/api/v1/asset-assignments', [
            'asset_id' => $inUseAsset->id,
            'employee_id' => $employee->id,
        ])->assertStatus(201);

        $this->getJson("/api/v1/reports/assets?status=IN_USE&category_id={$serItem->category_id}&employee_id={$employee->id}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.by_status.IN_USE', 1);

        // IT_STAFF RBAC restrictions
        $ticketId = $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => $availAsset->id,
            'issue_description' => 'Tes RBAC',
        ])->assertStatus(201)->json('data.id');

        $trashedTicketId = $this->postJson('/api/v1/maintenance-tickets', [
            'asset_id' => Asset::factory()->create(['status' => 'AVAILABLE'])->id,
            'issue_description' => 'Untuk trash',
        ])->assertStatus(201)->json('data.id');
        $this->deleteJson("/api/v1/maintenance-tickets/{$trashedTicketId}")->assertStatus(200);

        Sanctum::actingAs($staff);
        $this->postJson('/api/v1/asset-retirements', [])->assertStatus(403);
        $this->deleteJson("/api/v1/maintenance-tickets/{$ticketId}")->assertStatus(403);
        $this->getJson('/api/v1/maintenance-tickets/trash')->assertStatus(403);
        $this->postJson("/api/v1/maintenance-tickets/{$trashedTicketId}/restore")->assertStatus(403);
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
