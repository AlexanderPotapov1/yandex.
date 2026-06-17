<?php

namespace Tests\Unit;

use App\Actions\SyncYandexOrganizationReviewsAction;
use App\DTO\OrganizationData;
use App\DTO\ReviewData;
use App\Models\Organization;
use App\Models\User;
use App\Services\YandexMaps\MockYandexMapsParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ParserServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_mock_parser_returns_valid_structure(): void
    {
        $parser = new MockYandexMapsParser();
        $data = $parser->parse('https://yandex.ru/maps/org/test-cafe/1234567890/');

        $this->assertNotEmpty($data->title);
        $this->assertIsFloat($data->rating);
        $this->assertGreaterThan(0, $data->ratingsCount);
        $this->assertGreaterThan(0, $data->reviewsCount);
        $this->assertNotEmpty($data->reviews);
        $this->assertLessThanOrEqual(700, count($data->reviews));
    }

    public function test_sync_action_does_not_create_duplicate_reviews(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $organization = Organization::query()->create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test-cafe/1234567890/',
            'parse_status' => 'pending',
        ]);

        $data = new OrganizationData(
            title: 'Test Cafe',
            rating: 4.8,
            ratingsCount: 120,
            reviewsCount: 1,
            reviews: [
                new ReviewData(
                    externalId: 'review-1',
                    author: 'Ivan',
                    reviewedAt: '2026-06-01',
                    text: 'Good place',
                    rating: 5,
                ),
            ],
            placeId: 'place-1',
        );

        $action = new SyncYandexOrganizationReviewsAction();
        $action->execute($organization, $data);
        $action->execute($organization, $data);

        $this->assertDatabaseCount('reviews', 1);

        $review = $organization->reviews()->firstOrFail();
        $expectedHash = sha1(implode('|', [
            $organization->id,
            'Ivan',
            '2026-06-01',
            5,
            'good place',
        ]));

        $this->assertSame($expectedHash, $review->hash);
    }
}
