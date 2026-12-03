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

    public function test_admin_cannot_deactivate_or_demote_self_and_last_admin_is_protected(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $viewerRole = Role::query()->firstOrCreate(['code' => 'VIEWER'], ['name' => 'Viewer']);

        Sanctum::actingAs($admin);

        // Self-deactivate & self-demote blocked
        $this->patchJson("/api/v1/users/{$admin->id}", ['is_active' => false])->assertStatus(409);
        $this->patchJson("/api/v1/users/{$admin->id}", ['role_id' => $viewerRole->id])->assertStatus(409);

        // Another admin cannot deactivate the only other active admin if none left
        $secondAdmin = $this->createUserWithRole('ADMIN');
        Sanctum::actingAs($secondAdmin);

        // Deactivate first admin succeeds because secondAdmin is still active
        $this->patchJson("/api/v1/users/{$admin->id}", ['is_active' => false])->assertStatus(200);

        // Now secondAdmin cannot deactivate themselves (both self-guard and last-admin guard)
        $this->patchJson("/api/v1/users/{$secondAdmin->id}", ['is_active' => false])->assertStatus(409);
    }

    public function test_password_reset_revokes_existing_sanctum_tokens(): void
    {
        $admin = $this->createUserWithRole('ADMIN');
        $staff = $this->createUserWithRole('IT_STAFF');
        $oldToken = $staff->createToken('old-device')->plainTextToken;

        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/users/{$staff->id}", ['password' => 'new-secret-123'])->assertStatus(200);

        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/v1/me')->assertStatus(401);
    }

    private function createUserWithRole(string $code): User
    {
        $role = Role::query()->firstOrCreate(['code' => $code], ['name' => $code]);

        return User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
    }
}
