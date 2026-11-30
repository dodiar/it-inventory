<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\MaintenanceTicket;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PolicyAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_soft_delete_items(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $item = Item::factory()->create();

        $this->assertTrue($admin->can('delete', $item));
        $this->assertTrue($admin->can('restore', $item));
    }

    public function test_viewer_cannot_soft_delete_items(): void
    {
        $viewer = $this->createUserWithRole('VIEWER');
        $item = Item::factory()->create();

        $this->assertTrue($viewer->can('viewAny', Item::class));
        $this->assertTrue($viewer->can('view', $item));
        $this->assertFalse($viewer->can('delete', $item));
        $this->assertFalse($viewer->can('restore', $item));
    }

    public function test_it_staff_can_create_assets(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $asset = Asset::factory()->create();

        $this->assertTrue($staff->can('viewAny', Asset::class));
        $this->assertTrue($staff->can('create', Asset::class));
        $this->assertTrue($staff->can('update', $asset));
        $this->assertFalse($staff->can('delete', $asset));
        $this->assertFalse($staff->can('restore', $asset));
    }

    public function test_viewer_cannot_create_assets(): void
    {
        $viewer = $this->createUserWithRole('VIEWER');
        $asset = Asset::factory()->create();

        $this->assertFalse($viewer->can('create', Asset::class));
        $this->assertFalse($viewer->can('update', $asset));
    }

    public function test_it_staff_cannot_manage_roles_users_or_departments(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $staff = $this->createUserWithRole('IT_STAFF');
        $targetRole = Role::factory()->create();
        $targetUser = User::factory()->create();
        $department = Department::factory()->create();

        foreach ([$targetRole, $targetUser, $department] as $adminOnlyModel) {
            $modelClass = $adminOnlyModel::class;
            $this->assertTrue($admin->can('create', $modelClass));
            $this->assertTrue($admin->can('update', $adminOnlyModel));
            $this->assertTrue($admin->can('delete', $adminOnlyModel));

            $this->assertTrue($staff->can('viewAny', $modelClass));
            $this->assertFalse($staff->can('create', $modelClass));
            $this->assertFalse($staff->can('update', $adminOnlyModel));
            $this->assertFalse($staff->can('delete', $adminOnlyModel));
            $this->assertFalse($staff->can('restore', $adminOnlyModel));
        }
    }

    public function test_operational_policies_allow_staff_create_and_update_only(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $models = [
            Employee::factory()->create(),
            Location::factory()->create(),
            Category::factory()->create(),
            Unit::factory()->create(),
            MaintenanceTicket::factory()->create(),
        ];

        foreach ($models as $model) {
            $this->assertTrue($staff->can('create', $model::class));
            $this->assertTrue($staff->can('update', $model));
            $this->assertFalse($staff->can('delete', $model));
            $this->assertFalse($staff->can('restore', $model));
        }
    }

    public function test_inactive_or_trashed_user_is_denied_by_policies(): void
    {
        $inactiveAdmin = $this->createUserWithRole('ADMIN', ['is_active' => false]);
        $trashedAdmin = $this->createUserWithRole('ADMIN');
        $trashedAdmin->delete();

        $item = Item::factory()->create();

        $this->assertFalse(Gate::forUser($inactiveAdmin)->allows('viewAny', Item::class));
        $this->assertFalse(Gate::forUser($inactiveAdmin)->allows('delete', $item));
        $this->assertFalse(Gate::forUser($trashedAdmin)->allows('viewAny', Item::class));
        $this->assertFalse(Gate::forUser($trashedAdmin)->allows('delete', $item));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUserWithRole(string $roleCode, array $attributes = []): User
    {
        $role = Role::query()->firstOrCreate(
            ['code' => $roleCode],
            ['name' => $roleCode]
        );

        return User::factory()->create(array_merge([
            'role_id' => $role->id,
            'is_active' => true,
        ], $attributes));
    }
}
