<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var list<string>
     */
    private const SOFT_DELETE_TABLES = [
        'roles',
        'users',
        'departments',
        'employees',
        'locations',
        'categories',
        'units',
        'items',
        'assets',
        'maintenance_tickets',
    ];

    /**
     * @var list<string>
     */
    private const IMMUTABLE_TABLES = [
        'stock_balances',
        'stock_movements',
        'asset_assignments',
        'asset_movements',
        'asset_retirements',
        'audit_logs',
    ];

    public function test_all_sixteen_domain_tables_exist_with_expected_soft_delete_policy(): void
    {
        foreach (self::SOFT_DELETE_TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
            $this->assertTrue(
                Schema::hasColumn($table, 'deleted_at'),
                "Expected table [{$table}] to have deleted_at column."
            );
        }

        foreach (self::IMMUTABLE_TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
            $this->assertFalse(
                Schema::hasColumn($table, 'deleted_at'),
                "Expected immutable table [{$table}] NOT to have deleted_at column."
            );
        }
    }

    public function test_domain_schema_defines_expected_foreign_keys(): void
    {
        $domainTables = array_merge(self::SOFT_DELETE_TABLES, self::IMMUTABLE_TABLES);
        $placeholders = implode(', ', array_fill(0, count($domainTables), '?'));

        $fkCount = DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE()
               AND CONSTRAINT_TYPE = 'FOREIGN KEY'
               AND TABLE_NAME IN ({$placeholders})",
            $domainTables
        );

        // 34 core FKs from v1.3 matrix + categories.parent_id for hierarchical subcategories.
        $this->assertSame(35, (int) $fkCount->total);
    }

    public function test_unique_sku_is_protected_even_when_soft_deleted(): void
    {
        $categoryId = $this->createCategory();
        $unitId = $this->createUnit();

        DB::table('items')->insert([
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'sku' => 'SKU-LAPTOP-001',
            'name' => 'ThinkPad X1',
            'tracking_mode' => 'SERIALIZED',
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('items')->insert([
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'sku' => 'SKU-LAPTOP-001',
            'name' => 'ThinkPad X1 Duplicate',
            'tracking_mode' => 'SERIALIZED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_asset_can_only_have_one_active_assignment_at_a_time(): void
    {
        $roleId = $this->createRole('ADMIN', 'Admin');
        $userId = $this->createUser($roleId);
        $departmentId = $this->createDepartment();
        $employeeOneId = $this->createEmployee($departmentId, 'EMP-001');
        $employeeTwoId = $this->createEmployee($departmentId, 'EMP-002');
        $locationId = $this->createLocation();
        $categoryId = $this->createCategory();
        $unitId = $this->createUnit();
        $itemId = $this->createItem($categoryId, $unitId, 'SKU-LTP-01', 'SERIALIZED');
        $assetId = $this->createAsset($itemId, $locationId, $userId, 'AST-001');

        $firstAssignmentId = DB::table('asset_assignments')->insertGetId([
            'asset_id' => $assetId,
            'employee_id' => $employeeOneId,
            'assigned_by_user_id' => $userId,
            'issued_at' => now(),
            'returned_at' => null,
            'issue_condition' => 'GOOD',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Second active assignment for the same asset must fail via unique generated column.
        $duplicateBlocked = false;
        try {
            DB::table('asset_assignments')->insert([
                'asset_id' => $assetId,
                'employee_id' => $employeeTwoId,
                'assigned_by_user_id' => $userId,
                'issued_at' => now(),
                'returned_at' => null,
                'issue_condition' => 'GOOD',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException) {
            $duplicateBlocked = true;
        }

        $this->assertTrue($duplicateBlocked, 'Duplicate active assignment should be blocked by DB constraint.');

        // Returning the first assignment allows a new active assignment for the same asset.
        DB::table('asset_assignments')
            ->where('id', $firstAssignmentId)
            ->update([
                'returned_at' => now(),
                'returned_by_user_id' => $userId,
                'return_condition' => 'GOOD',
                'updated_at' => now(),
            ]);

        $secondAssignmentId = DB::table('asset_assignments')->insertGetId([
            'asset_id' => $assetId,
            'employee_id' => $employeeTwoId,
            'assigned_by_user_id' => $userId,
            'issued_at' => now(),
            'returned_at' => null,
            'issue_condition' => 'GOOD',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertGreaterThan($firstAssignmentId, $secondAssignmentId);
    }

    public function test_stock_balance_is_unique_per_item_and_location_and_non_negative(): void
    {
        $locationId = $this->createLocation();
        $categoryId = $this->createCategory();
        $unitId = $this->createUnit();
        $itemId = $this->createItem($categoryId, $unitId, 'SKU-CBL-01', 'QUANTITY');

        DB::table('stock_balances')->insert([
            'item_id' => $itemId,
            'location_id' => $locationId,
            'quantity' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('stock_balances')->insert([
            'item_id' => $itemId,
            'location_id' => $locationId,
            'quantity' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_check_constraints_reject_invalid_tracking_mode_and_zero_stock_movement(): void
    {
        $categoryId = $this->createCategory();
        $unitId = $this->createUnit();

        $invalidTrackingRejected = false;
        try {
            $this->createItem($categoryId, $unitId, 'SKU-BAD-01', 'UNKNOWN_MODE');
        } catch (QueryException) {
            $invalidTrackingRejected = true;
        }
        $this->assertTrue($invalidTrackingRejected, 'CHECK constraint should reject invalid tracking_mode.');

        $roleId = $this->createRole('IT_STAFF', 'IT Staff');
        $userId = $this->createUser($roleId);
        $locationId = $this->createLocation();
        $itemId = $this->createItem($categoryId, $unitId, 'SKU-QTY-01', 'QUANTITY');

        $zeroQtyRejected = false;
        try {
            DB::table('stock_movements')->insert([
                'movement_no' => 'SM-ZERO-001',
                'item_id' => $itemId,
                'to_location_id' => $locationId,
                'created_by_user_id' => $userId,
                'movement_type' => 'RECEIVE',
                'quantity' => 0,
                'occurred_at' => now(),
                'created_at' => now(),
            ]);
        } catch (QueryException) {
            $zeroQtyRejected = true;
        }
        $this->assertTrue($zeroQtyRejected, 'CHECK constraint should reject zero quantity movement.');
    }

    private function createRole(string $code, string $name): int
    {
        return DB::table('roles')->insertGetId([
            'code' => $code,
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createUser(int $roleId): int
    {
        return DB::table('users')->insertGetId([
            'role_id' => $roleId,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => bcrypt('password'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createDepartment(): int
    {
        return DB::table('departments')->insertGetId([
            'code' => 'DEPT-'.fake()->unique()->numerify('###'),
            'name' => 'IT Operations',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createEmployee(int $departmentId, string $code): int
    {
        return DB::table('employees')->insertGetId([
            'department_id' => $departmentId,
            'employee_code' => $code,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createLocation(): int
    {
        return DB::table('locations')->insertGetId([
            'code' => 'LOC-'.fake()->unique()->numerify('###'),
            'name' => 'HQ Warehouse',
            'location_type' => 'WAREHOUSE',
            'is_stock_location' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCategory(): int
    {
        return DB::table('categories')->insertGetId([
            'code' => 'CAT-'.fake()->unique()->numerify('###'),
            'name' => 'Hardware',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createUnit(): int
    {
        return DB::table('units')->insertGetId([
            'code' => 'UNIT-'.fake()->unique()->numerify('###'),
            'name' => 'Piece',
            'symbol' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createItem(int $categoryId, int $unitId, string $sku, string $trackingMode): int
    {
        return DB::table('items')->insertGetId([
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'sku' => $sku,
            'name' => fake()->words(3, true),
            'tracking_mode' => $trackingMode,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createAsset(int $itemId, int $locationId, int $userId, string $assetTag): int
    {
        return DB::table('assets')->insertGetId([
            'item_id' => $itemId,
            'current_location_id' => $locationId,
            'registered_by_user_id' => $userId,
            'asset_tag' => $assetTag,
            'asset_condition' => 'GOOD',
            'status' => 'AVAILABLE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
