<?php

namespace App\DTO;

class ReviewData
{
    public function __construct(
        public readonly ?string $externalId,
        public readonly ?string $author,
        public readonly ?string $reviewedAt,
        public readonly ?string $text,
        public readonly ?int $rating,
    ) {
    }
}
