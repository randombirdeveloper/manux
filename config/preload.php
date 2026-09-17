<?php

declare(strict_types=1);

$classes = [
    \App\Core\App::class,
    \App\Core\Container::class,
    \App\Core\Config::class,
    \App\Core\Path::class,
    \App\Core\FileLoader::class,
    \App\Core\ConfigLoader::class,
    \App\Http\Router::class,
    \App\Http\Pipeline::class,
    \App\Http\Psr7Request::class,
    \App\Http\Psr7Response::class,
    \App\I18n\Translator::class,
    \App\Core\I18n\TranslationSourceRegistry::class,
    \App\Core\Routing\RouteCatalog::class,
    \App\Database\Connection::class,
    \App\Database\EntityManager::class,
    \App\Database\QueryProfiler::class,
    \App\Cache\HybridCacheManager::class,
    \App\Resilience\CircuitBreaker::class,
    \App\Logging\Logger::class,
];

if (!defined('OPCACHE_PRELOAD_ACTIVE') && PHP_SAPI === 'cli') {
    return [
        'classes' => $classes,
    ];
}

foreach ($classes as $class) {
    if (!class_exists($class, false)) {
        class_exists($class, true);
    }
}

return [
    'classes' => $classes,
];
