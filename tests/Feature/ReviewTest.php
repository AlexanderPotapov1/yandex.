<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviews_endpoint_is_protected_by_auth(): void
    {
        $this->getJson('/api/organization/reviews')->assertStatus(401);
    }

    public function test_reviews_are_paginated_by_50_and_meta_is_correct(): void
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

        for ($index = 1; $index <= 60; $index += 1) {
            Review::query()->create([
                'organization_id' => $organization->id,
                'external_id' => 'review-'.$index,
                'author' => 'Author '.$index,
                'reviewed_at' => Carbon::parse('2026-06-01')->subDays($index)->toDateString(),
                'text' => 'Review '.$index,
                'rating' => ($index % 5) + 1,
                'hash' => sha1($organization->id.'|Author '.$index.'|'.Carbon::parse('2026-06-01')->subDays($index)->toDateString().'|'.(($index % 5) + 1).'|review '.$index),
            ]);
        }

        Sanctum::actingAs($user);

        $this->getJson('/api/organization/reviews')
            ->assertOk()
            ->assertJsonCount(50, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 50)
            ->assertJsonPath('meta.total', 60)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/organization/reviews?per_page=100')
            ->assertOk()
            ->assertJsonCount(50, 'data')
            ->assertJsonPath('meta.per_page', 50);
    }
}
