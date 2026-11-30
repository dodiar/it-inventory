<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMovement;
use App\Models\AssetRetirement;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\MaintenanceTicket;
use App\Models\Role;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_has_many_users(): void
    {
        $role = Role::factory()->create(['code' => 'ADMIN', 'name' => 'Administrator']);
        User::factory()->create(['role_id' => $role->id]);

        $this->assertSame(1, $role->users()->count());
    }

    public function test_user_belongs_to_role(): void
    {
        $role = Role::factory()->create(['code' => 'IT_STAFF', 'name' => 'IT Staff']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->assertNotNull($user->role);
        $this->assertInstanceOf(Role::class, $user->role);
        $this->assertSame('IT_STAFF', $user->role->code);
    }

    public function test_employee_belongs_to_department_and_home_location(): void
    {
        $department = Department::factory()->create();
        $location = Location::factory()->create();
        $user = User::factory()->create();
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'department_id' => $department->id,
            'home_location_id' => $location->id,
        ]);

        $this->assertInstanceOf(Department::class, $employee->department);
        $this->assertInstanceOf(Location::class, $employee->homeLocation);
        $this->assertInstanceOf(User::class, $employee->user);
        $this->assertSame($employee->id, $user->employee->id);
        $this->assertSame(1, $department->employees()->count());
    }

    public function test_item_has_many_assets_and_stock_balances(): void
    {
        $category = Category::factory()->create();
        $unit = Unit::factory()->create();
        $serializedItem = Item::factory()->serialized()->create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);
        $quantityItem = Item::factory()->quantity()->create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);
        $location = Location::factory()->stockLocation()->create();

        Asset::factory()->count(2)->create([
            'item_id' => $serializedItem->id,
            'current_location_id' => $location->id,
        ]);
        StockBalance::factory()->create([
            'item_id' => $quantityItem->id,
            'location_id' => $location->id,
            'quantity' => 25.500,
        ]);

        $this->assertInstanceOf(Category::class, $serializedItem->category);
        $this->assertInstanceOf(Unit::class, $serializedItem->unit);
        $this->assertCount(2, $serializedItem->assets);
        $this->assertCount(1, $quantityItem->stockBalances);
        $this->assertSame(1, $category->items()->count() - 1);
    }

    public function test_asset_belongs_to_item_and_location(): void
    {
        $location = Location::factory()->create();
        $user = User::factory()->create();
        $asset = Asset::factory()->create([
            'current_location_id' => $location->id,
            'registered_by_user_id' => $user->id,
        ]);

        $assignment = AssetAssignment::factory()->create([
            'asset_id' => $asset->id,
            'assigned_by_user_id' => $user->id,
        ]);
        $movement = AssetMovement::factory()->create([
            'asset_id' => $asset->id,
            'assignment_id' => $assignment->id,
            'to_location_id' => $location->id,
            'created_by_user_id' => $user->id,
        ]);
        $ticket = MaintenanceTicket::factory()->create([
            'asset_id' => $asset->id,
            'reported_by_user_id' => $user->id,
        ]);
        $retirement = AssetRetirement::factory()->create([
            'asset_id' => $asset->id,
            'approved_by_user_id' => $user->id,
            'recorded_by_user_id' => $user->id,
        ]);

        $this->assertInstanceOf(Item::class, $asset->item);
        $this->assertInstanceOf(Location::class, $asset->currentLocation);
        $this->assertInstanceOf(User::class, $asset->registeredBy);
        $this->assertCount(1, $asset->assignments);
        $this->assertCount(1, $asset->movements);
        $this->assertCount(1, $asset->maintenanceTickets);
        $this->assertSame($retirement->id, $asset->retirement->id);
        $this->assertSame($assignment->id, $movement->assignment->id);
        $this->assertSame($asset->id, $ticket->asset->id);
    }

    public function test_location_has_children_and_stock_balances(): void
    {
        $parentLocation = Location::factory()->create(['location_type' => 'BUILDING']);
        $childWarehouse = Location::factory()->stockLocation()->create(['parent_id' => $parentLocation->id]);
        $item = Item::factory()->quantity()->create();

        StockBalance::factory()->create([
            'item_id' => $item->id,
            'location_id' => $childWarehouse->id,
            'quantity' => 10,
        ]);
        StockMovement::factory()->create([
            'item_id' => $item->id,
            'from_location_id' => $parentLocation->id,
            'to_location_id' => $childWarehouse->id,
            'movement_type' => 'TRANSFER',
        ]);

        $this->assertSame($parentLocation->id, $childWarehouse->parent->id);
        $this->assertCount(1, $parentLocation->children);
        $this->assertCount(1, $childWarehouse->stockBalances);
        $this->assertCount(1, $item->stockMovements);
    }

    public function test_soft_delete_excludes_trashed_from_normal_query(): void
    {
        $item = Item::factory()->create();
        $item->delete();

        $this->assertCount(0, Item::all());
    }

    public function test_soft_deleted_item_retrievable_with_trashed(): void
    {
        $item = Item::factory()->create();
        $item->delete();

        $this->assertCount(1, Item::withTrashed()->get());
        $this->assertCount(1, Item::onlyTrashed()->get());
    }

    public function test_soft_deleted_item_can_be_restored(): void
    {
        $item = Item::factory()->create();
        $item->delete();
        Item::withTrashed()->findOrFail($item->id)->restore();

        $this->assertCount(1, Item::all());
        $this->assertNull(Item::findOrFail($item->id)->deleted_at);
    }

    public function test_audit_log_casts_json_and_links_to_actor(): void
    {
        $user = User::factory()->create();
        $log = AuditLog::create([
            'actor_user_id' => $user->id,
            'action' => 'CREATE',
            'entity_type' => 'items',
            'entity_id' => 1,
            'before_data' => null,
            'after_data' => ['sku' => 'SKU-TEST-01'],
            'ip_address' => '127.0.0.1',
        ]);

        $this->assertInstanceOf(User::class, $log->actor);
        $this->assertSame(['sku' => 'SKU-TEST-01'], $log->fresh()->after_data);
    }

    public function test_master_data_seeder_is_idempotent(): void
    {
        $this->seed(MasterDataSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->assertSame(3, Role::count());
        $this->assertSame(4, Category::count());
        $this->assertSame(4, Unit::count());
        $this->assertSame(2, Location::count());
        $this->assertDatabaseHas('users', ['email' => 'admin@itinventory.local']);
    }
}
