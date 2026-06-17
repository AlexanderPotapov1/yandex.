<?php

namespace Tests\Feature;

use App\Jobs\ParseYandexOrganizationJob;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_save_organization(): void
    {
        $this->postJson('/api/organization', [
            'url' => 'https://yandex.ru/maps/org/test/123',
        ])->assertStatus(401);
    }

    public function test_authenticated_user_can_save_valid_yandex_link(): void
    {
        Queue::fake();

        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/organization', [
            'url' => 'https://yandex.ru/maps/org/test-cafe/1234567890/',
        ]);

        $response->assertOk()
            ->assertJsonPath('organization.yandex_url', 'https://yandex.ru/maps/org/test-cafe/1234567890/')
            ->assertJsonPath('organization.parse_status', 'pending');

        Queue::assertPushed(ParseYandexOrganizationJob::class);
    }

    public function test_invalid_yandex_link_returns_validation_error(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/organization', [
            'url' => 'https://example.com',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['url']);
    }

    public function test_get_organization_returns_current_user_organization(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $organization = Organization::query()->create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test-cafe/1234567890/',
            'parse_status' => 'success',
            'title' => 'Test Cafe',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/organization')
            ->assertOk()
            ->assertJsonPath('organization.id', $organization->id)
            ->assertJsonPath('organization.title', 'Test Cafe');
    }

    public function test_refresh_endpoint_dispatches_parser_job_again(): void
    {
        Queue::fake();

        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $organization = Organization::query()->create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test-cafe/1234567890/',
            'parse_status' => 'success',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/organization/refresh')
            ->assertOk()
            ->assertJsonPath('organization.id', $organization->id)
            ->assertJsonPath('organization.parse_status', 'pending');

        Queue::assertPushed(ParseYandexOrganizationJob::class);
    }
}
