<?php

return [
    'yandex' => [
        'parser_mode' => env('YANDEX_PARSER_MODE', 'mock'),
        'parser_timeout' => (int) env('YANDEX_PARSER_TIMEOUT', 120),
        'parser_max_reviews' => (int) env('YANDEX_PARSER_MAX_REVIEWS', 700),
    ],
];
