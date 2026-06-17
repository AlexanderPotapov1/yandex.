<?php

namespace App\Actions;

use App\DTO\OrganizationData;
use App\Models\Organization;
use App\Models\Review;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SyncYandexOrganizationReviewsAction
{
    public function execute(Organization $organization, OrganizationData $data): Organization
    {
        return DB::transaction(function () use ($organization, $data): Organization {
            $organization->forceFill([
                'title' => $data->title,
                'rating' => $data->rating,
                'ratings_count' => $data->ratingsCount,
                'reviews_count' => $data->reviewsCount,
                'yandex_place_id' => $data->placeId ?? $organization->yandex_place_id,
                'parse_status' => 'success',
                'parse_error' => null,
                'last_parsed_at' => now(),
            ])->save();

            foreach ($data->reviews as $reviewData) {
                $normalizedText = $this->normalizeText($reviewData->text);
                $hash = sha1(implode('|', [
                    $organization->id,
                    $reviewData->author ?? '',
                    $reviewData->reviewedAt ?? '',
                    $reviewData->rating ?? '',
                    $normalizedText,
                ]));

                Review::query()->updateOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'hash' => $hash,
                    ],
                    [
                        'external_id' => $reviewData->externalId,
                        'author' => $reviewData->author,
                        'reviewed_at' => $reviewData->reviewedAt ? Carbon::parse($reviewData->reviewedAt)->toDateString() : null,
                        'text' => $reviewData->text,
                        'rating' => $reviewData->rating,
                    ]
                );
            }

            return $organization->refresh();
        });
    }

    private function normalizeText(?string $text): string
    {
        return Str::of((string) $text)->lower()->squish()->toString();
    }
}
