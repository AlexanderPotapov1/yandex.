<?php

namespace App\Services\YandexMaps;

use App\DTO\OrganizationData;
use App\DTO\ReviewData;
use App\Exceptions\YandexParsingException;
use Illuminate\Support\Facades\Process;
use JsonException;
use Throwable;

class PlaywrightYandexMapsParser implements YandexMapsParserInterface
{
    public function parse(string $url): OrganizationData
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new YandexParsingException('Invalid Yandex Maps URL.');
        }

        $script = base_path('parser/yandex-maps-parser.mjs');
        $timeout = (int) config('services.yandex.parser_timeout', 120);
        $maxReviews = (int) config('services.yandex.parser_max_reviews', 700);

        if (! file_exists($script)) {
            throw new YandexParsingException('Parser script is missing.');
        }

        try {
            $result = Process::timeout($timeout)
                ->path(base_path())
                ->run(['node', $script, $url, (string) $maxReviews]);
        } catch (Throwable $throwable) {
            throw new YandexParsingException(
                'Playwright parser failed or timed out: '.$throwable->getMessage(),
                previous: $throwable
            );
        }

        if ($result->failed()) {
            throw new YandexParsingException(trim($result->errorOutput()) ?: 'Playwright parser failed.');
        }

        $payload = trim($result->output());
        if ($payload === '') {
            throw new YandexParsingException('Parser returned an empty response.');
        }

        try {
            $decoded = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new YandexParsingException('Parser returned invalid JSON: '.$exception->getMessage(), previous: $exception);
        }

        if (! is_array($decoded) || ! isset($decoded['title'], $decoded['reviews'])) {
            throw new YandexParsingException('Parser returned invalid JSON structure.');
        }

        $reviews = [];
        foreach ($decoded['reviews'] as $review) {
            $reviews[] = new ReviewData(
                externalId: $review['externalId'] ?? null,
                author: $review['author'] ?? null,
                reviewedAt: $review['reviewedAt'] ?? null,
                text: $review['text'] ?? null,
                rating: isset($review['rating']) ? (int) $review['rating'] : null,
            );
        }

        return new OrganizationData(
            title: (string) $decoded['title'],
            rating: isset($decoded['rating']) ? (float) $decoded['rating'] : null,
            ratingsCount: (int) ($decoded['ratingsCount'] ?? 0),
            reviewsCount: (int) ($decoded['reviewsCount'] ?? count($reviews)),
            reviews: $reviews,
            placeId: $decoded['placeId'] ?? null,
        );
    }
}
