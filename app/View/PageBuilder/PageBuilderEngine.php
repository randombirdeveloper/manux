<?php

declare(strict_types=1);

namespace App\View\PageBuilder;

use App\View\Components\ComponentRegistry;
use App\View\Components\Forum\BreadcrumbComponent;
use App\View\Components\Forum\CategoryHeaderComponent;
use App\View\Components\Forum\CategoryListComponent;
use App\View\Components\Forum\FooterComponent;
use App\View\Components\Forum\ForumStatsComponent;
use App\View\Components\Forum\HeaderComponent;
use App\View\Components\Forum\PinnedThreadsComponent;
use App\View\Components\Forum\PollWidgetComponent;
use App\View\Components\Forum\PostListComponent;
use App\View\Components\Forum\ReplyEditorComponent;
use App\View\Components\Forum\SearchBoxComponent;
use App\View\Components\Forum\ThreadHeaderComponent;
use App\View\Components\Forum\ThreadListComponent;
use App\View\Components\HeroComponent;

class PageBuilderEngine
{
    private ComponentRegistry $registry;

    public function __construct(?ComponentRegistry $registry = null)
    {
        $this->registry = $registry ?? $this->resolveRegistry();
        $this->registerCoreComponents();
    }

    private function resolveRegistry(): ComponentRegistry
    {
        if (function_exists('app') && app()->has(ComponentRegistry::class)) {
            return app(ComponentRegistry::class);
        }
        return ComponentRegistry::getInstance();
    }

    private function registerCoreComponents(): void
    {
        $core = [
            'hero' => HeroComponent::class,
            'header' => HeaderComponent::class,
            'footer' => FooterComponent::class,
            'breadcrumb' => BreadcrumbComponent::class,
            'category-header' => CategoryHeaderComponent::class,
            'category-list' => CategoryListComponent::class,
            'thread-header' => ThreadHeaderComponent::class,
            'thread-list' => ThreadListComponent::class,
            'pinned-threads' => PinnedThreadsComponent::class,
            'post-list' => PostListComponent::class,
            'reply-editor' => ReplyEditorComponent::class,
            'forum-stats' => ForumStatsComponent::class,
            'search-box' => SearchBoxComponent::class,
            'poll-widget' => PollWidgetComponent::class,
        ];
        foreach ($core as $name => $class) {
            if ($this->registry->get($name) === null) {
                $this->registry->register(new $class());
            }
        }
    }

    public function getRegistry(): ComponentRegistry
    {
        return $this->registry;
    }

    public function renderPage(array $layoutData, array $contextData = []): string
    {
        $normalizedLayout = $this->normalizeLayoutSchema($layoutData);
        if (empty($normalizedLayout['sections'])) {
            return '';
        }

        $html = '';
        foreach ($normalizedLayout['sections'] as $section) {
            $html .= $this->renderSection($section, $contextData);
        }

        return $html;
    }

    public function normalizeLayoutSchema(array $layoutData): array
    {
        $version = (int)($layoutData['schema_version'] ?? 1);
        if ($version >= 2) {
            return $layoutData;
        }

        $normalized = $layoutData;
        $normalized['schema_version'] = 2;

        if (isset($normalized['components']) && !isset($normalized['sections'])) {
            $normalized['sections'] = [
                [
                    'id' => 'sec_default',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row_default',
                            'columns' => [
                                [
                                    'id' => 'col_default',
                                    'widgets' => $normalized['components'],
                                ],
                            ],
                        ],
                    ],
                ],
            ];
            unset($normalized['components']);
        }

        return $normalized;
    }

    public function renderSection(array $section, array $contextData = []): string
    {
        $rows = $section['rows'] ?? [];
        $style = $section['settings']['background'] ?? 'transparent';
        $fullWidth = !empty($section['settings']['full_width']);
        $containerClass = $fullWidth ? 'container--fluid' : 'container';

        $html = "<section class='builder-section py-6 bg-{$style}'>
            <div class='{$containerClass}'>";

        foreach ($rows as $row) {
            $html .= $this->renderRow($row, $contextData);
        }

        $html .= "</div></section>";
        return $html;
    }

    public function renderRow(array $row, array $contextData = []): string
    {
        $columns = $row['columns'] ?? [];
        $colCount = count($columns);
        $settings = $row['settings'] ?? [];

        $gapSetting = (string)($settings['gap'] ?? 'md');
        $gapSize = match ($gapSetting) {
            'none', '0' => 'gap-0',
            'sm', '3' => 'gap-3',
            'lg', '8' => 'gap-8',
            default => 'gap-6',
        };

        $alignSetting = (string)($settings['alignment'] ?? ($settings['align'] ?? 'stretch'));
        $alignItems = match ($alignSetting) {
            'start' => 'items-start',
            'center' => 'items-center',
            'end' => 'items-end',
            default => 'items-stretch',
        };

        if ($colCount === 2) {
            $gridClass = "grid grid-cols-1 lg:grid-cols-12 {$gapSize} {$alignItems}";
        } elseif ($colCount === 3) {
            $gridClass = "grid grid-cols-1 md:grid-cols-3 {$gapSize} {$alignItems}";
        } elseif ($colCount === 4) {
            $gridClass = "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 {$gapSize} {$alignItems}";
        } elseif ($colCount > 1) {
            $gridClass = "grid grid-cols-1 md:grid-cols-{$colCount} {$gapSize} {$alignItems}";
        } else {
            $gridClass = "";
        }

        $html = "<div class='builder-row {$gridClass} mb-6'>";
        foreach ($columns as $index => $column) {
            $html .= $this->renderColumn($column, $contextData, $colCount, $index);
        }
        $html .= "</div>";

        return $html;
    }

    public function renderColumn(array $column, array $contextData = [], int $colCount = 1, int $colIndex = 0): string
    {
        $widgets = $column['widgets'] ?? ($column['components'] ?? []);
        $settings = $column['settings'] ?? [];
        $spanClass = '';

        if (isset($settings['span']) && is_numeric($settings['span'])) {
            $span = max(1, min(12, (int)$settings['span']));
            $spanClass = "lg:col-span-{$span}";
        } elseif ($colCount === 2) {
            $spanClass = $colIndex === 0 ? 'lg:col-span-8' : 'lg:col-span-4';
        }

        $orderClass = '';
        if (isset($settings['order']) && is_numeric($settings['order'])) {
            $order = (int)$settings['order'];
            $orderClass = "order-{$order} lg:order-none";
        }

        $alignClass = match ($settings['align'] ?? 'start') {
            'center' => 'items-center',
            'end' => 'items-end',
            default => 'items-start',
        };

        $html = "<div class='builder-column flex flex-col gap-6 {$spanClass} {$orderClass} {$alignClass} w-full'>";
        foreach ($widgets as $widget) {
            $html .= $this->renderWidget($widget, $contextData);
        }
        $html .= "</div>";

        return $html;
    }

    public function renderWidget(array $widget, array $contextData = []): string
    {
        $componentName = $widget['component'] ?? ($widget['name'] ?? '');
        $props = $widget['props'] ?? [];
        $widgetId = (string)($widget['id'] ?? uniqid('w_', false));
        $props['widget_id'] = $widgetId;

        $component = $this->registry->get($componentName);
        if ($component === null) {
            return '';
        }

        $widgetContext = array_merge($contextData, ['widget_id' => $widgetId]);
        return $component->render($props, $widgetContext);
    }
}
