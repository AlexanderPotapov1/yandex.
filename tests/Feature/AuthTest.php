<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials(): void
    {
        User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->get('/sanctum/csrf-cookie');

        $response = $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ], [
            'X-CSRF-TOKEN' => csrf_token(),
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'test@example.com');
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->get('/sanctum/csrf-cookie');

        $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
        ], [
            'X-CSRF-TOKEN' => csrf_token(),
        ])->assertStatus(422);
    }

    public function test_authenticated_user_can_get_current_user(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user, 'web')
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.email', 'test@example.com');
    }

    public function test_logout_works(): void
    {
        User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->get('/sanctum/csrf-cookie');

        $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ], [
            'X-CSRF-TOKEN' => csrf_token(),
        ])->assertOk();

        $this->postJson('/api/logout', [], [
            'X-CSRF-TOKEN' => csrf_token(),
        ])->assertOk();

        $this->refreshApplication();

        $this->getJson('/api/user')->assertStatus(401);
    }
}
