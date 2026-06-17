<?php

namespace App\DTO;

class OrganizationData
{
    /**
     * @param array<int, ReviewData> $reviews
     */
    public function __construct(
        public readonly string $title,
        public readonly ?float $rating,
        public readonly int $ratingsCount,
        public readonly int $reviewsCount,
        public readonly array $reviews,
        public readonly ?string $placeId = null,
    ) {
    }
}
