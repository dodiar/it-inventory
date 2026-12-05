<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\MaintenanceTicket;
use App\Models\Role;
use App\Models\StockBalance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BladeWebUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login_and_login_page_renders_tabler_layout(): void
    {
        $this->get('/')->assertRedirect('/login');

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Masuk ke Akun Anda')
            ->assertSee('Sign in');
    }

    public function test_admin_can_login_view_dashboard_and_logout_via_web_session(): void
    {
        $admin = $this->createUserWithRole('ADMIN', 'Admin Blade');

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'Password123!',
        ])->assertRedirect('/');

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Admin Blade')
            ->assertSee('Dashboard');

        $this->post('/logout')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
    }

    public function test_deactivated_user_is_logged_out_and_redirected_to_login_with_flash_error(): void
    {
        $user = $this->createUserWithRole('IT_STAFF', 'Staff Nonaktif');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertRedirect('/');

        $this->get('/')->assertStatus(200);

        $user->forceFill(['is_active' => false])->save();
        auth()->forgetGuards();

        $this->get('/')
            ->assertRedirect('/login')
            ->assertSessionHas('error');
    }

    public function test_master_data_blade_crud_trash_and_restore_work_with_flash_messages(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $this->actingAs($admin);

        $this->post('/categories', [
            'code' => 'CAT-WEB-01',
            'name' => 'Periferal Web',
        ])->assertRedirect('/categories')
            ->assertSessionHas('success');

        $cat = Category::query()->where('code', 'CAT-WEB-01')->firstOrFail();

        $this->get('/categories')
            ->assertStatus(200)
            ->assertSee('Periferal Web');

        $this->delete("/categories/{$cat->id}")
            ->assertRedirect('/categories')
            ->assertSessionHas('success');

        $this->get('/categories?trash=1')
            ->assertStatus(200)
            ->assertSee('Periferal Web');

        $this->post("/categories/{$cat->id}/restore")
            ->assertRedirect('/categories?trash=1')
            ->assertSessionHas('success');

        $this->assertNull($cat->fresh()->deleted_at);
    }

    public function test_business_conflict_on_web_redirects_back_with_session_error_and_old_input(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();
        $employee = Employee::factory()->create();

        StockBalance::factory()->create([
            'item_id' => $item->id,
            'location_id' => $warehouse->id,
            'quantity' => 2,
        ]);

        $this->actingAs($staff);

        $this->from('/stock-movements')
            ->post('/stock-issues', [
                'item_id' => $item->id,
                'from_location_id' => $warehouse->id,
                'employee_id' => $employee->id,
                'quantity' => 10,
            ])
            ->assertRedirect('/stock-movements')
            ->assertSessionHas('error')
            ->assertSessionHasInput('quantity', 10);

        $this->assertSame('2.000', StockBalance::query()->where('item_id', $item->id)->where('location_id', $warehouse->id)->value('quantity'));
    }

    public function test_asset_lifecycle_and_detail_tabs_render_via_blade(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->serialized()->create();
        $warehouse = Location::factory()->stockLocation()->create();
        $employee = Employee::factory()->create();

        $this->actingAs($staff);

        $this->post('/assets', [
            'item_id' => $item->id,
            'current_location_id' => $warehouse->id,
            'asset_tag' => 'BLADE-AST-01',
            'asset_condition' => 'GOOD',
        ])->assertRedirect('/assets')
            ->assertSessionHas('success');

        $asset = Asset::query()->where('asset_tag', 'BLADE-AST-01')->firstOrFail();

        $this->get("/assets/{$asset->id}")
            ->assertStatus(200)
            ->assertSee('BLADE-AST-01')
            ->assertSee('Pergerakan Fisik');

        $this->post('/asset-assignments', [
            'asset_id' => $asset->id,
            'employee_id' => $employee->id,
            'redirect_to_asset' => 1,
        ])->assertRedirect("/assets/{$asset->id}")
            ->assertSessionHas('success');

        $this->assertSame('IN_USE', $asset->fresh()->status);

        $assignment = $asset->fresh()->activeAssignment;
        $this->post("/asset-assignments/{$assignment->id}/return", [
            'to_location_id' => $warehouse->id,
            'return_condition' => 'GOOD',
            'redirect_to_asset' => 1,
        ])->assertRedirect("/assets/{$asset->id}")
            ->assertSessionHas('success');

        $this->assertSame('AVAILABLE', $asset->fresh()->status);
    }

    public function test_viewer_sees_read_only_ui_and_is_blocked_from_mutations_and_admin_pages(): void
    {
        $viewer = $this->createUserWithRole('VIEWER');
        $this->actingAs($viewer);

        $this->get('/items')
            ->assertStatus(200)
            ->assertDontSee('+ Tambah Barang')
            ->assertDontSee('Trash');

        $this->post('/items', [])->assertStatus(403);
        $this->get('/users')->assertStatus(403);
        $this->get('/audit-logs')->assertStatus(403);
    }

    public function test_web_reports_and_csv_export_work_for_authenticated_users(): void
    {
        $viewer = $this->createUserWithRole('VIEWER');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();
        StockBalance::factory()->create([
            'item_id' => $item->id,
            'location_id' => $warehouse->id,
            'quantity' => 5,
        ]);

        $this->actingAs($viewer);

        $this->get('/reports/stock')->assertStatus(200)->assertSee($item->sku);
        $this->get('/reports/assets')->assertStatus(200);
        $this->get('/reports/stock-ledger')->assertStatus(200);

        $csv = $this->get('/reports/stock?format=csv');
        $csv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
    }

    public function test_modal_reopen_on_business_conflict_and_nullable_employee_issue(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        $item = Item::factory()->quantity()->create();
        $warehouse = Location::factory()->stockLocation()->create();

        StockBalance::factory()->create([
            'item_id' => $item->id,
            'location_id' => $warehouse->id,
            'quantity' => 5,
        ]);

        $this->actingAs($staff);

        $this->from('/stock-movements')
            ->followingRedirects()
            ->post('/stock-issues', [
                '_modal' => 'modal-issue',
                'item_id' => $item->id,
                'from_location_id' => $warehouse->id,
                'quantity' => 50,
            ])
            ->assertStatus(200)
            ->assertSee('data-open-modal="modal-issue"', false);

        // Issue without employee_id succeeds because employee_id is nullable
        $this->post('/stock-issues', [
            'item_id' => $item->id,
            'from_location_id' => $warehouse->id,
            'quantity' => 2,
        ])->assertRedirect('/stock-movements')
            ->assertSessionHas('success');

        $this->assertSame('3.000', StockBalance::query()->where('item_id', $item->id)->where('location_id', $warehouse->id)->value('quantity'));
    }

    public function test_non_admin_does_not_see_trashed_maintenance_tickets_on_asset_detail(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $staff = $this->createUserWithRole('IT_STAFF');
        $asset = Asset::factory()->create();

        $trashedTicket = MaintenanceTicket::factory()->create([
            'asset_id' => $asset->id,
            'ticket_no' => 'MNT-TRASH-999',
            'status' => 'OPEN',
        ]);
        $trashedTicket->delete();

        $this->actingAs($staff)
            ->get("/assets/{$asset->id}")
            ->assertStatus(200)
            ->assertDontSee('MNT-TRASH-999');

        $this->actingAs($admin)
            ->get("/assets/{$asset->id}")
            ->assertStatus(200)
            ->assertSee('MNT-TRASH-999')
            ->assertSee('Trashed');
    }

    private function createUserWithRole(string $code, string $name = 'Test User'): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create([
            'role_id' => $role->id,
            'name' => $name,
            'password' => Hash::make('Password123!'),
            'is_active' => true,
        ]);
    }
}
