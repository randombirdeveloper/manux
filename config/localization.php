<?php

declare(strict_types=1);

return [
    'default' => $_ENV['APP_LOCALE'] ?? 'tr',
    'fallback' => 'en',
    'locales' => ['tr', 'en', 'de'],
    'languages' => [
        'tr' => [
            'code' => 'tr',
            'label' => 'TR',
            'name' => 'Türkçe',
            'country' => 'tr',
            'flag' => 'images/flags/tr.png',
            'direction' => 'ltr',
            'enabled' => true,
        ],
        'en' => [
            'code' => 'en',
            'label' => 'EN',
            'name' => 'English',
            'country' => 'us',
            'flag' => 'images/flags/us.png',
            'direction' => 'ltr',
            'enabled' => true,
        ],
        'de' => [
            'code' => 'de',
            'label' => 'DE',
            'name' => 'Deutsch',
            'country' => 'de',
            'flag' => 'images/flags/de.png',
            'direction' => 'ltr',
            'enabled' => true,
        ],
    ],
];
