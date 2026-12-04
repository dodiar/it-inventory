<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Location;
use App\Models\MaintenanceTicket;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiContractAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_private_api_groups_return_401_json_when_unauthenticated(): void
    {
        $endpoints = [
            '/api/v1/me',
            '/api/v1/roles',
            '/api/v1/users',
            '/api/v1/departments',
            '/api/v1/units',
            '/api/v1/categories',
            '/api/v1/locations',
            '/api/v1/employees',
            '/api/v1/items',
            '/api/v1/stock-balances',
            '/api/v1/stock-movements',
            '/api/v1/assets',
            '/api/v1/asset-assignments',
            '/api/v1/maintenance-tickets',
            '/api/v1/asset-retirements',
            '/api/v1/audit-logs',
            '/api/v1/reports/stock',
            '/api/v1/reports/assets',
            '/api/v1/reports/stock-ledger',
        ];

        foreach ($endpoints as $endpoint) {
            $this->getJson($endpoint)
                ->assertStatus(401)
                ->assertJsonPath('message', 'Unauthenticated.');
        }
    }

    public function test_login_rate_limiter_returns_429_after_exceeding_threshold(): void
    {
        $role = Role::query()->firstOrCreate(['code' => 'ADMIN'], ['name' => 'ADMIN']);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'ratelimit@example.com',
            'password' => Hash::make('CorrectPass123!'),
            'is_active' => true,
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'WrongPassword!',
            ])->assertStatus(401);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'WrongPassword!',
        ])->assertStatus(429);
    }

    public function test_search_parameters_are_resilient_against_sql_injection_payloads(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $item = Item::factory()->serialized()->create(['name' => 'Laptop ThinkPad', 'sku' => 'LAP-SQLI-01']);
        Location::factory()->stockLocation()->create(['name' => 'Gudang Utama']);
        Employee::factory()->create(['name' => 'Budi Santoso']);
        $asset = Asset::factory()->create(['item_id' => $item->id, 'asset_tag' => 'AST-SQLI-01']);
        MaintenanceTicket::factory()->create(['asset_id' => $asset->id, 'ticket_no' => 'MT-SQLI-01']);

        Sanctum::actingAs($admin);

        $payloads = [
            "' OR '1'='1",
            '"; DROP TABLE items; --',
            '%_\\',
        ];

        $searchEndpoints = [
            '/api/v1/items',
            '/api/v1/locations',
            '/api/v1/employees',
            '/api/v1/assets',
            '/api/v1/maintenance-tickets',
            '/api/v1/reports/stock',
        ];

        foreach ($payloads as $payload) {
            foreach ($searchEndpoints as $endpoint) {
                $res = $this->getJson($endpoint.'?search='.urlencode($payload));
                $res->assertStatus(200);
                $this->assertCount(0, $res->json('data') ?? []);
            }
        }

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_mass_assignment_cannot_overwrite_protected_fields(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $otherUser = $this->createUserWithRole('IT_STAFF');
        $category = Category::factory()->create();
        $unit = Unit::factory()->create();
        $locA = Location::factory()->stockLocation()->create();
        $locB = Location::factory()->stockLocation()->create();

        Sanctum::actingAs($admin);

        $itemRes = $this->postJson('/api/v1/items', [
            'id' => 99999,
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'sku' => 'MASS-ITEM-01',
            'name' => 'Mouse Wireless',
            'tracking_mode' => 'QUANTITY',
            'deleted_at' => now()->toISOString(),
            'created_at' => '2000-01-01 00:00:00',
        ])->assertStatus(201);

        $this->assertNotSame(99999, $itemRes->json('data.id'));
        $this->assertDatabaseHas('items', [
            'id' => $itemRes->json('data.id'),
            'deleted_at' => null,
        ]);

        $serItem = Item::factory()->serialized()->create();
        $assetRes = $this->postJson('/api/v1/assets', [
            'item_id' => $serItem->id,
            'current_location_id' => $locA->id,
            'asset_tag' => 'MASS-AST-01',
            'status' => 'RETIRED',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'AVAILABLE');

        $assetId = $assetRes->json('data.id');

        $this->patchJson("/api/v1/assets/{$assetId}", [
            'notes' => 'Safe metadata update',
            'status' => 'RETIRED',
            'current_location_id' => $locB->id,
            'registered_by_user_id' => $otherUser->id,
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'AVAILABLE')
            ->assertJsonPath('data.current_location_id', $locA->id)
            ->assertJsonPath('data.registered_by_user_id', $admin->id);
    }

    public function test_sensitive_fields_and_stack_traces_are_never_exposed_in_responses(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $staffRole = Role::query()->firstOrCreate(['code' => 'IT_STAFF'], ['name' => 'IT_STAFF']);

        Sanctum::actingAs($admin);

        $created = $this->postJson('/api/v1/users', [
            'role_id' => $staffRole->id,
            'name' => 'Secret Check User',
            'email' => 'secret-check@example.com',
            'password' => 'SuperSecret999!',
        ])->assertStatus(201);

        $userId = $created->json('data.id');

        foreach (['/api/v1/me', '/api/v1/users', "/api/v1/users/{$userId}", '/api/v1/audit-logs'] as $endpoint) {
            $body = json_encode($this->getJson($endpoint)->assertStatus(200)->json());
            $this->assertStringNotContainsString('SuperSecret999!', (string) $body);
            $this->assertStringNotContainsString('remember_token', (string) $body);
            $this->assertStringNotContainsString('"password"', (string) $body);
        }

        $notFound = $this->getJson('/api/v1/items/999999')->assertStatus(404);
        $this->assertArrayNotHasKey('trace', $notFound->json());
        $this->assertArrayNotHasKey('exception', $notFound->json());

        // Trigger 409 conflict without leaking SQL trace
        $asset = Asset::factory()->create(['status' => 'RETIRED']);
        $conflict = $this->patchJson("/api/v1/assets/{$asset->id}", ['notes' => 'Blocked'])->assertStatus(409);
        $this->assertArrayNotHasKey('trace', $conflict->json());
        $this->assertArrayNotHasKey('exception', $conflict->json());
    }

    public function test_six_immutable_tables_have_no_delete_or_patch_endpoints(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        Sanctum::actingAs($admin);

        $this->deleteJson('/api/v1/stock-balances/1')->assertStatus(404);
        $this->patchJson('/api/v1/stock-balances/1', [])->assertStatus(404);

        foreach ([
            '/api/v1/stock-movements/1',
            '/api/v1/asset-assignments/1',
            '/api/v1/asset-retirements/1',
            '/api/v1/audit-logs/1',
            '/api/v1/assets/1/movements',
        ] as $endpoint) {
            $this->deleteJson($endpoint)->assertStatus(405);
            $this->patchJson($endpoint, [])->assertStatus(405);
        }
    }

    public function test_soft_deleted_records_return_404_on_normal_show_and_are_hidden_from_index(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        Sanctum::actingAs($admin);

        $category = Category::factory()->create();
        $unit = Unit::factory()->create();
        $item = Item::factory()->create();
        $asset = Asset::factory()->create(['status' => 'AVAILABLE']);

        $targets = [
            '/api/v1/categories' => $category->id,
            '/api/v1/units' => $unit->id,
            '/api/v1/items' => $item->id,
            '/api/v1/assets' => $asset->id,
        ];

        foreach ($targets as $base => $id) {
            $this->deleteJson("{$base}/{$id}")->assertStatus(200);
            $this->getJson("{$base}/{$id}")->assertStatus(404);

            $indexIds = collect($this->getJson($base)->assertStatus(200)->json('data'))->pluck('id')->all();
            $this->assertNotContains($id, $indexIds);

            $trashIds = collect($this->getJson("{$base}/trash")->assertStatus(200)->json('data'))->pluck('id')->all();
            $this->assertContains($id, $trashIds);

            $this->postJson("{$base}/{$id}/restore")->assertStatus(200);
            $this->getJson("{$base}/{$id}")->assertStatus(200);
        }
    }

    public function test_health_endpoint_is_public_and_returns_expected_contract(): void
    {
        $this->getJson('/api/v1/health')
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonStructure(['data' => ['status'], 'message']);
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
