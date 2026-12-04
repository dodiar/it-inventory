<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SpaAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_stateful_spa_login_without_csrf_token_returns_419(): void
    {
        $role = Role::query()->firstOrCreate(['code' => 'ADMIN'], ['name' => 'ADMIN']);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'spa-csrf@example.com',
            'password' => Hash::make('Password123!'),
            'is_active' => true,
        ]);

        $this->app['env'] = 'local';

        try {
            $this->withHeaders([
                'Origin' => 'http://localhost:5173',
                'Referer' => 'http://localhost:5173',
            ])->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'Password123!',
            ])->assertStatus(419);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_stateful_spa_login_me_and_logout_flow_works_with_csrf_cookie(): void
    {
        $role = Role::query()->firstOrCreate(['code' => 'ADMIN'], ['name' => 'ADMIN']);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'spa-ok@example.com',
            'password' => Hash::make('Password123!'),
            'is_active' => true,
        ]);

        $csrfResponse = $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173',
        ])->get('/sanctum/csrf-cookie');

        $csrfResponse->assertStatus(204);

        $xsrfCookie = collect($csrfResponse->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'XSRF-TOKEN');

        $this->assertNotNull($xsrfCookie);

        $loginResponse = $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173',
            'X-XSRF-TOKEN' => $xsrfCookie->getValue(),
        ])->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('data.token', null)
            ->assertJsonPath('data.user.email', $user->email);

        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173',
        ])->getJson('/api/v1/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', $user->email);

        $meCookies = $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173',
            'X-XSRF-TOKEN' => session()->token(),
        ])->postJson('/api/v1/auth/logout');

        $meCookies->assertStatus(200);
    }

    public function test_deactivating_spa_user_returns_403_and_invalidates_stateful_session(): void
    {
        $role = Role::query()->firstOrCreate(['code' => 'ADMIN'], ['name' => 'ADMIN']);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'spa-deactivate@example.com',
            'password' => Hash::make('Password123!'),
            'is_active' => true,
        ]);

        $csrfResponse = $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173',
        ])->get('/sanctum/csrf-cookie');

        $xsrfCookie = collect($csrfResponse->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'XSRF-TOKEN');

        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173',
            'X-XSRF-TOKEN' => $xsrfCookie->getValue(),
        ])->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertStatus(200);

        $user->forceFill(['is_active' => false])->save();
        auth()->forgetGuards();

        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173',
        ])->getJson('/api/v1/me')
            ->assertStatus(403);

        // Even if reactivated, the invalidated session must require re-authentication (401)
        $user->forceFill(['is_active' => true])->save();
        auth()->forgetGuards();

        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173',
        ])->getJson('/api/v1/me')
            ->assertStatus(401);
    }
}
