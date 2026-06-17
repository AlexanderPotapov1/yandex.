<?php

namespace App\Services\YandexMaps;

use App\DTO\OrganizationData;
use App\DTO\ReviewData;

class MockYandexMapsParser implements YandexMapsParserInterface
{
    public function parse(string $url): OrganizationData
    {
        $seed = abs(crc32($url));
        $titles = [
            'Кафе Центральное',
            'Сервисный центр Север',
            'Медицинский кабинет Арт',
            'Студия Дизайна Контур',
        ];

        $title = $titles[$seed % count($titles)];
        $ratingsCount = 124 + ($seed % 500);
        $rating = round(4.1 + (($seed % 9) / 10), 1);
        $reviewTotal = min(700, max(20, 48 + ($seed % 180)));
        $reviews = [];

        for ($i = 1; $i <= $reviewTotal; $i++) {
            $reviews[] = new ReviewData(
                externalId: sprintf('mock-%s-%d', $seed, $i),
                author: 'Автор '.$i,
                reviewedAt: now()->subDays($i)->toDateString(),
                text: 'Это демонстрационный отзыв №'.$i.' для локального режима парсера.',
                rating: (($i + $seed) % 5) + 1,
            );
        }

        return new OrganizationData(
            title: $title,
            rating: $rating,
            ratingsCount: $ratingsCount,
            reviewsCount: $reviewTotal,
            reviews: $reviews,
            placeId: 'mock-'.substr((string) $seed, 0, 10),
        );
    }
}
