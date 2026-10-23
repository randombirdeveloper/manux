<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin;

use App\Core\Container;
use App\Logging\Logger;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSettingsRepositoryInterface;

final class BlogHomeLayoutMigrator
{
    private static bool $checkedInProcess = false;

    public static function migrateIfNeeded(Container $container): void
    {
        if (self::$checkedInProcess && (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production') !== 'testing') {
            return;
        }

        if (!$container->has(BlogSettingsRepositoryInterface::class)) {
            return;
        }

        $cache = $container->has(\Psr\SimpleCache\CacheInterface::class)
            ? $container->get(\Psr\SimpleCache\CacheInterface::class)
            : ($container->has(\App\Cache\Cache::class) ? $container->get(\App\Cache\Cache::class) : null);
        if ($cache !== null && (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production') !== 'testing') {
            try {
                if ($cache->get('blog_home_layout_migrated_default') === '1') {
                    self::$checkedInProcess = true;
                    return;
                }
            } catch (\Throwable) {
                $cache = null;
            }
        }

        $settingsRepo = $container->get(BlogSettingsRepositoryInterface::class);
        try {
            $isMigrated = (string)($settingsRepo->get('default', 'home_layout_migrated') ?? '0');
        } catch (\Throwable $e) {
            if ($container->has(Logger::class)) {
                $container->get(Logger::class)->warning($e->getMessage(), ['action' => 'blog_settings_migration']);
            }
            return;
        }
        if ($isMigrated === '1') {
            self::$checkedInProcess = true;
            if ($cache !== null && (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production') !== 'testing') {
                try {
                    $cache->set('blog_home_layout_migrated_default', '1', 86400);
                } catch (\Throwable) {
                    $cache = null;
                }
            }
            return;
        }

        $layoutRepo = null;
        if ($container->has(\App\Modules\Experience\Domain\Repository\PageLayoutRepositoryInterface::class)) {
            $layoutRepo = $container->get(\App\Modules\Experience\Domain\Repository\PageLayoutRepositoryInterface::class);
        } elseif ($container->has(\App\Application\Contracts\PageLayoutRepositoryInterface::class)) {
            $layoutRepo = $container->get(\App\Application\Contracts\PageLayoutRepositoryInterface::class);
        }

        if ($layoutRepo === null) {
            return;
        }

        try {
            $layout = $layoutRepo->getLayoutBySlug('home', 'default');
            if ($layout !== null && !empty($layout['layout_data'])) {
                $layoutData = is_array($layout['layout_data']) ? $layout['layout_data'] : json_decode((string)$layout['layout_data'], true);
                if (is_array($layoutData)) {
                    $jsonStr = (string)json_encode($layoutData);
                    if (!str_contains($jsonStr, '"blog_slider"') && !str_contains($jsonStr, '"blog-slider"')) {
                        $sliderEnabled = (bool)($settingsRepo->get('default', 'slider_enabled') ?? true);
                        $sliderPeriod = (string)($settingsRepo->get('default', 'slider_period') ?? '30d');
                        $sliderLimit = (int)($settingsRepo->get('default', 'slider_limit') ?? 5);
                        $sliderAutoplay = (bool)($settingsRepo->get('default', 'slider_autoplay') ?? false);

                        $newSection = [
                            'id' => 'sec-blog-slider',
                            'settings' => ['background' => 'transparent', 'full_width' => false],
                            'rows' => [
                                [
                                    'id' => 'row-blog-slider',
                                    'columns' => [
                                        [
                                            'id' => 'col-blog-slider',
                                            'widgets' => [
                                                [
                                                    'id' => 'w-blog-slider',
                                                    'component' => 'blog_slider',
                                                    'props' => [
                                                        'enabled' => $sliderEnabled,
                                                        'period' => $sliderPeriod,
                                                        'limit' => $sliderLimit,
                                                        'autoplay' => $sliderAutoplay,
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ];

                        $sections = $layoutData['sections'] ?? [];
                        $heroIndex = -1;
                        foreach ($sections as $idx => $section) {
                            if (($section['id'] ?? '') === 'sec-hero') {
                                $heroIndex = $idx;
                                break;
                            }
                        }

                        if ($heroIndex >= 0) {
                            array_splice($sections, $heroIndex + 1, 0, [$newSection]);
                        } else {
                            array_unshift($sections, $newSection);
                        }

                        $layoutData['sections'] = $sections;
                        $layoutRepo->saveLayout(
                            (string)($layout['name'] ?? 'home'),
                            'home',
                            $layoutData,
                            (string)($layout['route_pattern'] ?? ''),
                            'default'
                        );
                    }
                }
            }
            $settingsRepo->set('default', 'home_layout_migrated', '1');
        } catch (\Throwable $e) {
            if ($container->has(Logger::class)) {
                $container->get(Logger::class)->warning($e->getMessage(), ['action' => 'blog_layout_migration']);
            }
        }
    }
}
