<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Item;
use App\Models\Role;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_soft_delete_and_restore_unused_item_with_audit_logs(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $item = Item::factory()->create(['sku' => 'SKU-DEL-01']);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/items/{$item->id}")
            ->assertStatus(200);

        $this->assertSoftDeleted('items', ['id' => $item->id]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'SOFT_DELETE',
            'entity_type' => 'items',
            'entity_id' => $item->id,
        ]);

        // Hidden from normal endpoints
        $this->getJson("/api/v1/items/{$item->id}")->assertStatus(404);
        $this->getJson('/api/v1/items')->assertJsonCount(0, 'data');

        // Visible in trash
        $this->getJson('/api/v1/items/trash')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'SKU-DEL-01');

        // Restore
        $this->postJson("/api/v1/items/{$item->id}/restore")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $item->id);

        $this->assertNull($item->fresh()->deleted_at);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'RESTORE',
            'entity_type' => 'items',
            'entity_id' => $item->id,
        ]);
    }

    public function test_trashed_item_sku_cannot_be_reused(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $item = Item::factory()->create(['sku' => 'SKU-RESERVED-01']);

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/v1/items/{$item->id}")->assertStatus(200);

        $this->postJson('/api/v1/items', [
            'category_id' => $item->category_id,
            'unit_id' => $item->unit_id,
            'sku' => 'SKU-RESERVED-01',
            'name' => 'Duplicate SKU',
            'tracking_mode' => 'SERIALIZED',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['sku']);
    }

    public function test_cannot_delete_or_change_tracking_mode_of_item_with_history(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $serializedItem = Item::factory()->serialized()->create();
        Asset::factory()->create(['item_id' => $serializedItem->id]);

        $quantityItem = Item::factory()->quantity()->create();
        StockBalance::factory()->create(['item_id' => $quantityItem->id]);
        StockMovement::factory()->create(['item_id' => $quantityItem->id]);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/items/{$serializedItem->id}")->assertStatus(409);
        $this->deleteJson("/api/v1/items/{$quantityItem->id}")->assertStatus(409);

        $this->patchJson("/api/v1/items/{$serializedItem->id}", ['tracking_mode' => 'QUANTITY'])
            ->assertStatus(409);
        $this->patchJson("/api/v1/items/{$quantityItem->id}", ['tracking_mode' => 'SERIALIZED'])
            ->assertStatus(409);

        $otherUnit = Unit::factory()->create();
        $this->patchJson("/api/v1/items/{$quantityItem->id}", ['unit_id' => $otherUnit->id])
            ->assertStatus(409);
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
