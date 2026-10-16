<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Components;

use App\Core\Container;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\View\Components\AbstractComponent;

final class BlogSliderComponent extends AbstractComponent
{
    private ?BlogStatsService $statsService;
    private ?BlogSettingsService $settingsService;

    public function __construct(
        ?BlogStatsService $statsService = null,
        ?BlogSettingsService $settingsService = null
    ) {
        $this->statsService = $statsService;
        $this->settingsService = $settingsService;
    }

    public function getName(): string
    {
        return 'blog_slider';
    }

    public function getCategory(): string
    {
        return 'blog';
    }

    public function getIcon(): string
    {
        return 'images';
    }

    public function getDefaultProps(): array
    {
        return [
            'enabled' => true,
            'period' => '30d',
            'limit' => 5,
            'autoplay' => false,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'enabled' => 'toggle',
            'period' => 'select:7d,30d,all',
            'limit' => 'number',
            'autoplay' => 'toggle',
        ];
    }

    public function getPropsSchema(): array
    {
        return [
            'enabled' => [
                'type' => 'boolean',
                'label' => 'blog.page_builder.prop_enabled',
                'default' => true,
            ],
            'period' => [
                'type' => 'select',
                'label' => 'blog.page_builder.prop_period',
                'default' => '30d',
                'options' => [
                    '7d' => 'blog.page_builder.period_7d',
                    '30d' => 'blog.page_builder.period_30d',
                    'all' => 'blog.page_builder.period_all',
                ],
            ],
            'limit' => [
                'type' => 'number',
                'label' => 'blog.page_builder.prop_limit',
                'default' => 5,
                'min' => 1,
                'max' => 20,
            ],
            'autoplay' => [
                'type' => 'boolean',
                'label' => 'blog.page_builder.prop_autoplay',
                'default' => false,
            ],
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $settingsService = $this->resolveSettingsService();
        $statsService = $this->resolveStatsService();

        if ($settingsService === null || $statsService === null) {
            return '';
        }

        $tenantId = (string)($slots['tenant_id'] ?? ($_SESSION['tenant_id'] ?? 'default'));
        if ($tenantId === '') {
            $tenantId = 'default';
        }

        if (empty($props)) {
            $pbProps = $this->resolvePageBuilderProps($tenantId);
            if ($pbProps !== null) {
                $props = $pbProps;
            }
        }

        $enabled = true;
        if (isset($props['enabled'])) {
            $enabled = (bool)$props['enabled'];
        } elseif ($settingsService !== null) {
            $enabled = (bool)$settingsService->get('slider_enabled', true, $tenantId);
        }

        if (isset($props['visible']) && !(bool)$props['visible']) {
            $enabled = false;
        }

        if (!$enabled) {
            return '';
        }

        $period = (string)($props['period'] ?? $settingsService->get('slider_period', '30d', $tenantId));
        $limit = isset($props['limit']) ? (int)$props['limit'] : (int)$settingsService->get('slider_limit', 5, $tenantId);
        $autoplay = isset($props['autoplay']) ? (bool)$props['autoplay'] : (bool)$settingsService->get('slider_autoplay', false, $tenantId);

        $posts = $statsService->getPopularPosts($tenantId, $limit, $period);
        if (empty($posts)) {
            return '';
        }

        \App\View\Theme\StyleLoader::getInstance()
            ->enqueue('blog_css')
            ->enqueue('blog_slider_js');

        return (new BlogSliderRenderer())->renderMarkup($posts, $autoplay, $period);
    }

    private function resolveStatsService(): ?BlogStatsService
    {
        if ($this->statsService !== null) {
            return $this->statsService;
        }

        if (function_exists('app') && app()->has(BlogStatsService::class)) {
            return app(BlogStatsService::class);
        }

        if (Container::getInstance()->has(BlogStatsService::class)) {
            return Container::getInstance()->get(BlogStatsService::class);
        }

        return null;
    }

    private function resolveSettingsService(): ?BlogSettingsService
    {
        if ($this->settingsService !== null) {
            return $this->settingsService;
        }

        if (function_exists('app') && app()->has(BlogSettingsService::class)) {
            return app(BlogSettingsService::class);
        }

        if (Container::getInstance()->has(BlogSettingsService::class)) {
            return Container::getInstance()->get(BlogSettingsService::class);
        }

        return null;
    }

    private function resolvePageBuilderProps(string $tenantId): ?array
    {
        try {
            if (function_exists('app') && app()->has(\App\View\PageBuilder\LayoutManager::class)) {
                $layoutManager = app(\App\View\PageBuilder\LayoutManager::class);
                $blogLayout = $layoutManager->getLayoutBySlug('blog', $tenantId);
                if ($blogLayout !== null && !empty($blogLayout['layout_data'])) {
                    $widgetProps = $this->findWidgetPropsInLayoutData($blogLayout['layout_data']);
                    if ($widgetProps !== null) {
                        return $widgetProps;
                    }
                }
            }

            if (function_exists('app') && app()->has(\App\View\Shell\ForumShell::class)) {
                $forumShell = app(\App\View\Shell\ForumShell::class);
                $activeTheme = function_exists('theme_name') ? theme_name() : 'default';
                $shellDoc = $forumShell->resolveShellDocument($tenantId, $activeTheme);
                if (!empty($shellDoc->nodes)) {
                    $widgetProps = $this->findWidgetPropsInNodes($shellDoc->nodes);
                    if ($widgetProps !== null) {
                        return $widgetProps;
                    }
                }
            }
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
        }

        return null;
    }

    private function findWidgetPropsInNodes(array $nodes): ?array
    {
        foreach ($nodes as $node) {
            $name = (string)($node['name'] ?? ($node['component'] ?? ''));
            if ($name === 'blog_slider' || $name === 'blog-slider') {
                return (array)($node['props'] ?? []);
            }
            if (!empty($node['children']) && is_array($node['children'])) {
                $found = $this->findWidgetPropsInNodes($node['children']);
                if ($found !== null) {
                    return $found;
                }
            }
        }
        return null;
    }

    private function findWidgetPropsInLayoutData(array $layoutData): ?array
    {
        $sections = $layoutData['sections'] ?? [];
        foreach ($sections as $section) {
            $rows = $section['rows'] ?? [];
            foreach ($rows as $row) {
                $columns = $row['columns'] ?? [];
                foreach ($columns as $column) {
                    $widgets = $column['widgets'] ?? ($column['components'] ?? []);
                    foreach ($widgets as $widget) {
                        $name = (string)($widget['component'] ?? ($widget['name'] ?? ''));
                        if ($name === 'blog_slider' || $name === 'blog-slider') {
                            return (array)($widget['props'] ?? []);
                        }
                    }
                }
            }
        }
        return null;
    }
}
