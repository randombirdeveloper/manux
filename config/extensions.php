<?php

declare(strict_types=1);

use App\Core\Env;

if (!defined('EXTENSIONS_ALLOW_UNSIGNED')) {
    define('EXTENSIONS_ALLOW_UNSIGNED', Env::bool('EXTENSIONS_ALLOW_UNSIGNED', false));
}

return [
    'sources' => [
        'platform' => ['path' => 'extensions/platform', 'trusted' => true],
        'modules' => ['path' => 'app/Modules', 'trusted' => true],
        'plugins' => ['path' => 'app/Plugins', 'trusted' => true],
        'official' => ['path' => 'extensions/official', 'trusted' => true],
        'themes' => ['path' => 'themes', 'trusted' => true],
        'local' => ['path' => 'extensions/local', 'trusted' => false],
        'installed' => ['path' => 'extensions/installed', 'trusted' => false],
        'composer' => ['enabled' => true, 'trusted' => false],
    ],
    'security' => [
        'allow_unsigned' => (bool)constant('EXTENSIONS_ALLOW_UNSIGNED'),
    ],
    'default_scope' => 'global',
    'cache' => [
        'enabled' => true,
        'path' => 'storage/framework/cache/extension-runtime-snapshot.php',
    ],
];
