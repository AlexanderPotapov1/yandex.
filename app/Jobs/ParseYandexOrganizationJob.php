<?php

namespace App\Jobs;

use App\Actions\SyncYandexOrganizationReviewsAction;
use App\Exceptions\YandexParsingException;
use App\Models\Organization;
use App\Services\YandexMaps\YandexMapsParserInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ParseYandexOrganizationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout;
    public int $tries = 3;

    public function __construct(public readonly int $organizationId)
    {
        $this->timeout = (int) config('services.yandex.parser_timeout', 120);
    }

    public function handle(YandexMapsParserInterface $parser, SyncYandexOrganizationReviewsAction $action): void
    {
        $organization = Organization::query()->findOrFail($this->organizationId);
        $organization->forceFill([
            'parse_status' => 'processing',
            'parse_error' => null,
        ])->save();

        try {
            $data = $parser->parse($organization->yandex_url);
            $action->execute($organization, $data);
        } catch (Throwable $throwable) {
            $organization->forceFill([
                'parse_status' => 'failed',
                'parse_error' => $this->formatError($throwable),
            ])->save();

            throw $throwable;
        }
    }

    private function formatError(Throwable $throwable): string
    {
        $message = trim($throwable->getMessage());
        return $message !== '' ? $message : class_basename($throwable);
    }
}
