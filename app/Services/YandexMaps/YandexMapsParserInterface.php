<?php

namespace App\Services\YandexMaps;

use App\DTO\OrganizationData;

interface YandexMapsParserInterface
{
    public function parse(string $url): OrganizationData;
}
