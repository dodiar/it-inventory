<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_and_get_token(): void
    {
        $adminRole = Role::factory()->create(['code' => 'ADMIN', 'name' => 'Administrator']);
        $user = User::factory()->create([
            'role_id' => $adminRole->id,
            'email' => 'admin@itinventory.local',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@itinventory.local',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'is_active',
                        'role' => ['code', 'name', 'description'],
                        'last_login_at',
                    ],
                ],
                'message',
            ])
            ->assertJsonPath('data.user.email', 'admin@itinventory.local')
            ->assertJsonPath('data.user.role.code', 'ADMIN')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token')
            ->assertJsonMissingPath('data.user.deleted_at');

        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $role = Role::factory()->create(['code' => 'ADMIN', 'name' => 'Administrator']);
        User::factory()->create([
            'role_id' => $role->id,
            'email' => 'admin@itinventory.local',
            'password' => Hash::make('correct-password'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@itinventory.local',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJsonStructure(['message']);
    }

    public function test_login_fails_for_inactive_user(): void
    {
        $role = Role::factory()->create(['code' => 'IT_STAFF', 'name' => 'IT Staff']);
        User::factory()->create([
            'role_id' => $role->id,
            'email' => 'inactive@itinventory.local',
            'password' => Hash::make('secret123'),
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@itinventory.local',
            'password' => 'secret123',
        ]);

        $response->assertStatus(403)
            ->assertJson(['message' => 'Akun dinonaktifkan.']);
    }

    public function test_login_fails_for_soft_deleted_user(): void
    {
        $role = Role::factory()->create(['code' => 'IT_STAFF', 'name' => 'IT Staff']);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'trashed@itinventory.local',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $user->delete();

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'trashed@itinventory.local',
            'password' => 'secret123',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Kredensial tidak valid atau akun tidak ditemukan.']);
    }

    public function test_logout_revokes_token(): void
    {
        $role = Role::factory()->create(['code' => 'ADMIN', 'name' => 'Administrator']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $plainTextToken = $user->createToken('test-device')->plainTextToken;

        $logoutResponse = $this->withToken($plainTextToken)
            ->postJson('/api/v1/auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson(['message' => 'Logout berhasil.']);

        // Reset in-memory auth guard cache so the follow-up request validates against DB.
        $this->app['auth']->forgetGuards();

        $meResponse = $this->withToken($plainTextToken)
            ->getJson('/api/v1/me');

        $meResponse->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_me_returns_user_data_when_authenticated(): void
    {
        $role = Role::factory()->create(['code' => 'VIEWER', 'name' => 'Viewer']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $plainTextToken = $user->createToken('test-device')->plainTextToken;

        $response = $this->withToken($plainTextToken)
            ->getJson('/api/v1/me');

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role.code', 'VIEWER')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token')
            ->assertJsonMissingPath('data.deleted_at');
    }

    public function test_me_returns_401_when_unauthenticated(): void
    {
        $response = $this->getJson('/api/v1/me');

        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_active_user_middleware_blocks_trashed_user(): void
    {
        $role = Role::factory()->create(['code' => 'IT_STAFF', 'name' => 'IT Staff']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $user->delete();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/me');

        $response->assertStatus(403)
            ->assertJson(['message' => 'Akun tidak aktif atau telah dihapus.']);
    }

    public function test_active_user_middleware_revokes_token_for_deactivated_user(): void
    {
        $role = Role::factory()->create(['code' => 'IT_STAFF', 'name' => 'IT Staff']);
        $user = User::factory()->create(['role_id' => $role->id, 'is_active' => true]);
        $plainTextToken = $user->createToken('test-device')->plainTextToken;

        $user->update(['is_active' => false]);

        $firstAttempt = $this->withToken($plainTextToken)->getJson('/api/v1/me');
        $firstAttempt->assertStatus(403);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $secondAttempt = $this->withToken($plainTextToken)->getJson('/api/v1/me');
        $secondAttempt->assertStatus(401);
    }

    public function test_login_validates_payload(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'not-an-email',
            'password' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
