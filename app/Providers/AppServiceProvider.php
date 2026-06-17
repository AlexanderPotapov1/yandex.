<?php

namespace App\Providers;

use App\Services\YandexMaps\MockYandexMapsParser;
use App\Services\YandexMaps\PlaywrightYandexMapsParser;
use App\Services\YandexMaps\YandexMapsParserInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(YandexMapsParserInterface::class, function () {
            return match (config('services.yandex.parser_mode', 'mock')) {
                'playwright' => new PlaywrightYandexMapsParser(),
                default => new MockYandexMapsParser(),
            };
        });
    }

    public function boot(): void
    {
        //
    }
}
