<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\Role;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Inventory\StockReceiptService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.connections.mysql.database') !== 'it_inventory_test') {
            $this->markTestSkipped('ConcurrencyTest requires MySQL it_inventory_test database.');
        }
    }

    public function test_parallel_stock_issues_never_oversell_or_produce_negative_balance(): void
    {
        $suffix = strtoupper(Str::random(6));
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create(['sku' => "CONC-SKU-{$suffix}"]);
        $warehouse = Location::factory()->stockLocation()->create(['code' => "CONC-LOC-{$suffix}"]);
        $employee = Employee::factory()->create(['employee_code' => "CONC-EMP-{$suffix}"]);

        try {
            app(StockReceiptService::class)->handle([
                'item_id' => $item->id,
                'to_location_id' => $warehouse->id,
                'quantity' => 10,
                'movement_no' => "CONC-RCV-{$suffix}",
            ], $staff);

            $results = $this->runWorkers([
                [
                    'action' => 'stock_issue',
                    'actor_id' => $staff->id,
                    'payload' => [
                        'item_id' => $item->id,
                        'from_location_id' => $warehouse->id,
                        'employee_id' => $employee->id,
                        'quantity' => 6,
                        'movement_no' => "CONC-ISS-1-{$suffix}",
                    ],
                ],
                [
                    'action' => 'stock_issue',
                    'actor_id' => $staff->id,
                    'payload' => [
                        'item_id' => $item->id,
                        'from_location_id' => $warehouse->id,
                        'employee_id' => $employee->id,
                        'quantity' => 6,
                        'movement_no' => "CONC-ISS-2-{$suffix}",
                    ],
                ],
                [
                    'action' => 'stock_issue',
                    'actor_id' => $staff->id,
                    'payload' => [
                        'item_id' => $item->id,
                        'from_location_id' => $warehouse->id,
                        'employee_id' => $employee->id,
                        'quantity' => 6,
                        'movement_no' => "CONC-ISS-3-{$suffix}",
                    ],
                ],
            ]);

            $okCount = collect($results)->where('status', 'ok')->count();
            $conflictCount = collect($results)->where('status', 'conflict')->count();
            $errorCount = collect($results)->where('status', 'error')->count();

            $this->assertSame(0, $errorCount, 'Unexpected worker error: '.json_encode($results));
            $this->assertSame(1, $okCount);
            $this->assertSame(2, $conflictCount);

            $balance = StockBalance::query()
                ->where('item_id', $item->id)
                ->where('location_id', $warehouse->id)
                ->value('quantity');

            $this->assertSame('4.000', $balance);
            $this->assertSame(1, StockMovement::query()->where('item_id', $item->id)->where('movement_type', 'ISSUE')->count());
        } finally {
            $this->cleanupRecords(
                itemIds: [$item->id],
                locationIds: [$warehouse->id],
                employeeIds: [$employee->id],
                userIds: [$staff->id],
            );
        }
    }

    public function test_parallel_asset_assignments_allow_only_one_active_holder(): void
    {
        $suffix = strtoupper(Str::random(6));
        $staff = $this->createUserWithRole('IT_STAFF');
        $asset = Asset::factory()->create(['asset_tag' => "CONC-AST-{$suffix}", 'status' => 'AVAILABLE']);
        $emp1 = Employee::factory()->create(['employee_code' => "CONC-E1-{$suffix}"]);
        $emp2 = Employee::factory()->create(['employee_code' => "CONC-E2-{$suffix}"]);
        $emp3 = Employee::factory()->create(['employee_code' => "CONC-E3-{$suffix}"]);

        try {
            $results = $this->runWorkers([
                ['action' => 'asset_assign', 'actor_id' => $staff->id, 'payload' => ['asset_id' => $asset->id, 'employee_id' => $emp1->id]],
                ['action' => 'asset_assign', 'actor_id' => $staff->id, 'payload' => ['asset_id' => $asset->id, 'employee_id' => $emp2->id]],
                ['action' => 'asset_assign', 'actor_id' => $staff->id, 'payload' => ['asset_id' => $asset->id, 'employee_id' => $emp3->id]],
            ]);

            $okCount = collect($results)->where('status', 'ok')->count();
            $conflictCount = collect($results)->where('status', 'conflict')->count();
            $errorCount = collect($results)->where('status', 'error')->count();

            $this->assertSame(0, $errorCount, 'Unexpected worker error: '.json_encode($results));
            $this->assertSame(1, $okCount);
            $this->assertSame(2, $conflictCount);

            $this->assertSame(1, AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('returned_at')->count());
            $this->assertSame('IN_USE', $asset->fresh()->status);
        } finally {
            $this->cleanupRecords(
                assetIds: [$asset->id],
                employeeIds: [$emp1->id, $emp2->id, $emp3->id],
                userIds: [$staff->id],
            );
        }
    }

    public function test_parallel_opposite_stock_transfers_preserve_total_without_deadlock(): void
    {
        $suffix = strtoupper(Str::random(6));
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create(['sku' => "CONC-OPP-{$suffix}"]);
        $locA = Location::factory()->stockLocation()->create(['code' => "CONC-LA-{$suffix}"]);
        $locB = Location::factory()->stockLocation()->create(['code' => "CONC-LB-{$suffix}"]);

        try {
            app(StockReceiptService::class)->handle([
                'item_id' => $item->id,
                'to_location_id' => $locA->id,
                'quantity' => 50,
                'movement_no' => "CONC-ORCV-A-{$suffix}",
            ], $staff);

            app(StockReceiptService::class)->handle([
                'item_id' => $item->id,
                'to_location_id' => $locB->id,
                'quantity' => 50,
                'movement_no' => "CONC-ORCV-B-{$suffix}",
            ], $staff);

            $results = $this->runWorkers([
                [
                    'action' => 'stock_transfer',
                    'actor_id' => $staff->id,
                    'payload' => [
                        'item_id' => $item->id,
                        'from_location_id' => $locA->id,
                        'to_location_id' => $locB->id,
                        'quantity' => 15,
                        'movement_no' => "CONC-OTRF-1-{$suffix}",
                    ],
                ],
                [
                    'action' => 'stock_transfer',
                    'actor_id' => $staff->id,
                    'payload' => [
                        'item_id' => $item->id,
                        'from_location_id' => $locB->id,
                        'to_location_id' => $locA->id,
                        'quantity' => 10,
                        'movement_no' => "CONC-OTRF-2-{$suffix}",
                    ],
                ],
            ]);

            $this->assertSame(2, collect($results)->where('status', 'ok')->count(), 'Unexpected worker result: '.json_encode($results));

            $balA = StockBalance::query()->where('item_id', $item->id)->where('location_id', $locA->id)->value('quantity');
            $balB = StockBalance::query()->where('item_id', $item->id)->where('location_id', $locB->id)->value('quantity');

            $this->assertSame('45.000', $balA);
            $this->assertSame('55.000', $balB);
            $this->assertSame('100.000', bcadd((string) $balA, (string) $balB, 3));
        } finally {
            $this->cleanupRecords(
                itemIds: [$item->id],
                locationIds: [$locA->id, $locB->id],
                userIds: [$staff->id],
            );
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $jobs
     * @return array<int, array<string, mixed>>
     */
    private function runWorkers(array $jobs): array
    {
        $workerPath = base_path('tests/Support/concurrency-worker.php');
        $processes = [];

        foreach ($jobs as $job) {
            $encoded = base64_encode(json_encode($job, JSON_THROW_ON_ERROR));
            $process = new Process([PHP_BINARY, $workerPath, $encoded], base_path(), [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => 'mysql',
                'DB_DATABASE' => 'it_inventory_test',
            ]);
            $process->start();
            $processes[] = $process;
        }

        $results = [];
        foreach ($processes as $process) {
            $process->wait();
            $output = trim($process->getOutput());
            $decoded = json_decode($output, true);
            $results[] = is_array($decoded)
                ? $decoded
                : ['status' => 'error', 'message' => $output ?: $process->getErrorOutput()];
        }

        return $results;
    }

    /**
     * @param  array<int, int>  $itemIds
     * @param  array<int, int>  $locationIds
     * @param  array<int, int>  $employeeIds
     * @param  array<int, int>  $assetIds
     * @param  array<int, int>  $userIds
     */
    private function cleanupRecords(
        array $itemIds = [],
        array $locationIds = [],
        array $employeeIds = [],
        array $assetIds = [],
        array $userIds = [],
    ): void {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach ([
                'audit_logs',
                'asset_retirements',
                'maintenance_tickets',
                'asset_movements',
                'asset_assignments',
                'stock_movements',
                'stock_balances',
                'assets',
                'items',
                'units',
                'categories',
                'employees',
                'locations',
                'departments',
                'users',
                'roles',
            ] as $table) {
                DB::table($table)->truncate();
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
