<?php

namespace App\Actions;

use App\Jobs\ParseYandexOrganizationJob;
use App\Models\Organization;
use App\Models\User;

class SaveOrganizationAction
{
    public function execute(User $user, string $url): Organization
    {
        $organization = Organization::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'yandex_url' => $url,
                'parse_status' => 'pending',
                'parse_error' => null,
            ]
        );

        ParseYandexOrganizationJob::dispatch($organization->id);

        return $organization->refresh();
    }
}
