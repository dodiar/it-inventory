<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MasterDataCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/v1/items')->assertStatus(401);
        $this->postJson('/api/v1/departments', [])->assertStatus(401);
    }

    public function test_admin_can_crud_departments_units_categories_employees_and_items(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        Sanctum::actingAs($admin);

        // Department
        $deptRes = $this->postJson('/api/v1/departments', [
            'code' => 'FIN',
            'name' => 'Finance',
        ])->assertStatus(201)->assertJsonPath('data.code', 'FIN');
        $deptId = $deptRes->json('data.id');

        $this->patchJson("/api/v1/departments/{$deptId}", ['name' => 'Finance & Accounting'])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Finance & Accounting');

        // Unit & Category
        $unitId = $this->postJson('/api/v1/units', [
            'code' => 'UNIT',
            'name' => 'Unit',
            'symbol' => 'unit',
        ])->assertStatus(201)->json('data.id');

        $categoryId = $this->postJson('/api/v1/categories', [
            'code' => 'LAP',
            'name' => 'Laptop',
        ])->assertStatus(201)->json('data.id');

        // Location & Employee
        $locationId = $this->postJson('/api/v1/locations', [
            'code' => 'LOC-HQ',
            'name' => 'Headquarters',
            'location_type' => 'OFFICE',
        ])->assertStatus(201)->json('data.id');

        $this->postJson('/api/v1/employees', [
            'department_id' => $deptId,
            'home_location_id' => $locationId,
            'employee_code' => 'EMP-100',
            'name' => 'Budi Santoso',
        ])->assertStatus(201)->assertJsonPath('data.department.code', 'FIN');

        // Item
        $itemRes = $this->postJson('/api/v1/items', [
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'sku' => 'SKU-LAP-100',
            'name' => 'ThinkPad T14',
            'brand' => 'Lenovo',
            'model' => 'Gen 5',
            'tracking_mode' => 'SERIALIZED',
        ])->assertStatus(201)->assertJsonPath('data.sku', 'SKU-LAP-100');

        $itemId = $itemRes->json('data.id');

        $this->getJson('/api/v1/items?search=ThinkPad&tracking_mode=SERIALIZED')
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'links', 'meta', 'message'])
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/v1/items/{$itemId}")
            ->assertStatus(200)
            ->assertJsonPath('data.unit.code', 'UNIT');
    }

    public function test_viewer_can_read_but_cannot_mutate_master_data(): void
    {
        $viewer = $this->createUserWithRole('VIEWER');
        $item = Item::factory()->create();

        Sanctum::actingAs($viewer);

        $this->getJson('/api/v1/items')->assertStatus(200);
        $this->getJson("/api/v1/items/{$item->id}")->assertStatus(200);

        $this->postJson('/api/v1/items', [])->assertStatus(403);
        $this->patchJson("/api/v1/items/{$item->id}", ['name' => 'Nope'])->assertStatus(403);
        $this->deleteJson("/api/v1/items/{$item->id}")->assertStatus(403);
    }

    public function test_it_staff_can_create_operational_masters_but_cannot_manage_departments_or_delete(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $category = Category::factory()->create();
        $unit = Unit::factory()->create();
        $department = Department::factory()->create();

        Sanctum::actingAs($staff);

        // Allowed operational write
        $itemId = $this->postJson('/api/v1/items', [
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'sku' => 'SKU-STF-01',
            'name' => 'Cat6 Cable',
            'tracking_mode' => 'QUANTITY',
        ])->assertStatus(201)->json('data.id');

        // Forbidden admin-only department mutation
        $this->postJson('/api/v1/departments', ['code' => 'OPS', 'name' => 'Ops'])->assertStatus(403);
        $this->patchJson("/api/v1/departments/{$department->id}", ['name' => 'Ops 2'])->assertStatus(403);

        // Forbidden soft delete & trash/restore for IT_STAFF
        $this->deleteJson("/api/v1/items/{$itemId}")->assertStatus(403);
        $this->getJson('/api/v1/items/trash')->assertStatus(403);
    }

    public function test_department_and_employee_soft_delete_guards(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $department = Department::factory()->create();
        $employee = Employee::factory()->create(['department_id' => $department->id]);

        Sanctum::actingAs($admin);

        // Department with active employee cannot be deleted
        $this->deleteJson("/api/v1/departments/{$department->id}")->assertStatus(409);

        // Delete employee first, then department succeeds
        $this->deleteJson("/api/v1/employees/{$employee->id}")->assertStatus(200);
        $this->deleteJson("/api/v1/departments/{$department->id}")->assertStatus(200);

        // Cannot restore employee while parent department is still trashed
        $this->postJson("/api/v1/employees/{$employee->id}/restore")->assertStatus(409);

        // Restore department first, then restore employee succeeds
        $this->postJson("/api/v1/departments/{$department->id}/restore")->assertStatus(200);
        $this->postJson("/api/v1/employees/{$employee->id}/restore")->assertStatus(200);
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
