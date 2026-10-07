<?php

declare(strict_types=1);

return [
    'sources' => [
        'platform' => 'extensions/platform',
        'modules' => 'app/Modules',
        'plugins' => 'app/Plugins',
        'official' => 'extensions/official',
        'composer' => true,
    ],
    'default_scope' => 'global',
    'cache' => [
        'enabled' => true,
        'path' => 'storage/framework/cache/extension-runtime-snapshot.php',
    ],
];
