<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_users_and_roles_without_leaking_secrets(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $staffRole = Role::query()->firstOrCreate(['code' => 'IT_STAFF'], ['name' => 'IT Staff']);

        Sanctum::actingAs($admin);

        $userRes = $this->postJson('/api/v1/users', [
            'role_id' => $staffRole->id,
            'name' => 'Staff Baru',
            'email' => 'staff.baru@itinventory.local',
            'password' => 'secret1234',
        ])->assertStatus(201)
            ->assertJsonPath('data.email', 'staff.baru@itinventory.local')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');

        $createdUserId = $userRes->json('data.id');

        $audit = AuditLog::query()
            ->where('entity_type', 'users')
            ->where('entity_id', $createdUserId)
            ->where('action', 'CREATE')
            ->firstOrFail();

        $this->assertArrayNotHasKey('password', $audit->after_data);
        $this->assertArrayNotHasKey('remember_token', $audit->after_data);
    }

    public function test_it_staff_cannot_mutate_users_or_roles(): void
    {
        $staff = $this->createUserWithRole('IT_STAFF');
        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/roles', ['code' => 'AUDITOR', 'name' => 'Auditor'])->assertStatus(403);
        $this->postJson('/api/v1/users', [
            'role_id' => $staff->role_id,
            'name' => 'X',
            'email' => 'x@itinventory.local',
            'password' => 'secret1234',
        ])->assertStatus(403);
    }

    public function test_soft_deleting_user_revokes_tokens_and_blocks_self_delete(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $staffRole = Role::query()->firstOrCreate(['code' => 'IT_STAFF'], ['name' => 'IT Staff']);
        $targetUser = User::factory()->create([
            'role_id' => $staffRole->id,
            'password' => Hash::make('secret1234'),
            'is_active' => true,
        ]);
        $targetUser->createToken('device-1');

        Sanctum::actingAs($admin);

        // Self-delete blocked
        $this->deleteJson("/api/v1/users/{$admin->id}")->assertStatus(409);

        // Delete target user revokes tokens and deactivates account
        $this->deleteJson("/api/v1/users/{$targetUser->id}")->assertStatus(200);

        $this->assertSoftDeleted('users', ['id' => $targetUser->id]);
        $this->assertFalse($targetUser->fresh()->is_active);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Trashed user cannot login
        $this->postJson('/api/v1/auth/login', [
            'email' => $targetUser->email,
            'password' => 'secret1234',
        ])->assertStatus(401);
    }

    public function test_role_used_by_active_user_cannot_be_soft_deleted(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $viewerRole = Role::query()->firstOrCreate(['code' => 'VIEWER'], ['name' => 'Viewer']);
        User::factory()->create(['role_id' => $viewerRole->id]);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/roles/{$viewerRole->id}")->assertStatus(409);
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
