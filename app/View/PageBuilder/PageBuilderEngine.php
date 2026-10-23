<?php

declare(strict_types=1);

namespace App\View\PageBuilder;

use App\View\Components\ComponentRegistry;
use App\View\Components\Forum\{
    ActiveMembersComponent, AnnouncementComponent, BentoStripComponent, BreadcrumbComponent,
    CategoryHeaderComponent, CategoryListComponent, FooterComponent,
    ForumSidebarComponent, ForumStatsComponent, HeaderComponent,
    LastTopicsComponent, LeaderboardComponent, PinnedThreadsComponent,
    PollWidgetComponent, PostListComponent, ReplyEditorComponent,
    SearchBoxComponent, ThreadHeaderComponent, ThreadListComponent,
    WorkspacePortalComponent, WorkspaceSplitComponent
};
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
        if (function_exists('app') && app()->hasBindingOrInstance(ComponentRegistry::class)) {
            return app(ComponentRegistry::class);
        }
        return ComponentRegistry::getInstance();
    }

    private function registerCoreComponents(): void
    {
        $core = [
            'hero' => HeroComponent::class, 'header' => HeaderComponent::class, 'footer' => FooterComponent::class,
            'breadcrumb' => BreadcrumbComponent::class, 'category-header' => CategoryHeaderComponent::class,
            'category-list' => CategoryListComponent::class, 'thread-header' => ThreadHeaderComponent::class,
            'thread-list' => ThreadListComponent::class, 'last-topics' => LastTopicsComponent::class,
            'pinned-threads' => PinnedThreadsComponent::class, 'post-list' => PostListComponent::class,
            'reply-editor' => ReplyEditorComponent::class, 'forum-stats' => ForumStatsComponent::class,
            'forum-sidebar' => ForumSidebarComponent::class, 'announcement' => AnnouncementComponent::class,
            'active-members' => ActiveMembersComponent::class, 'search-box' => SearchBoxComponent::class,
            'poll-widget' => PollWidgetComponent::class, 'leaderboard' => LeaderboardComponent::class,
            'workspace-split' => WorkspaceSplitComponent::class, 'bento-strip' => BentoStripComponent::class,
            'workspace-portal' => WorkspacePortalComponent::class,
            'custom-card' => \App\View\Components\Custom\CustomCardComponent::class,
            'custom-accordion' => \App\View\Components\Custom\AccordionComponent::class,
            'custom-text' => \App\View\Components\Custom\CustomTextComponent::class,
            'custom-image' => \App\View\Components\Custom\CustomImageComponent::class,
            'custom-button' => \App\View\Components\Custom\CustomButtonComponent::class,
            'custom-link' => \App\View\Components\Custom\CustomLinkComponent::class,
            'custom-alert' => \App\View\Components\Custom\CustomAlertComponent::class,
            'custom-spacer' => \App\View\Components\Custom\SpacerComponent::class,
            'custom-divider' => \App\View\Components\Custom\DividerComponent::class,
            'custom-video' => \App\View\Components\Custom\CustomVideoComponent::class,
            'custom-countdown' => \App\View\Components\Custom\CountdownComponent::class,
            'custom-progress' => \App\View\Components\Custom\ProgressComponent::class,
            'custom-tabs' => \App\View\Components\Custom\TabsComponent::class,
            'custom-quote' => \App\View\Components\Custom\QuoteComponent::class,
            'custom-embed' => \App\View\Components\Custom\EmbedComponent::class,
            'custom-stats-grid' => \App\View\Components\Custom\StatsGridComponent::class,
            'custom-cta' => \App\View\Components\Custom\CtaComponent::class,
            'custom-testimonial' => \App\View\Components\Custom\TestimonialComponent::class,
            'footer-social-links' => \App\View\Components\FooterSocialLinksComponent::class,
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
        if ((int)($layoutData['schema_version'] ?? 1) >= 2) {
            return $layoutData;
        }
        $normalized = $layoutData;
        $normalized['schema_version'] = 2;
        if (isset($normalized['components']) && !isset($normalized['sections'])) {
            $normalized['sections'] = [[
                'id' => 'sec_default',
                'settings' => ['background' => 'transparent', 'full_width' => false],
                'rows' => [['id' => 'row_default', 'columns' => [['id' => 'col_default', 'widgets' => $normalized['components']]]]],
            ]];
            unset($normalized['components']);
        }
        return $normalized;
    }

    public function renderSection(array $section, array $contextData = []): string
    {
        if (($section['visible'] ?? true) === false || ($section['settings']['visible'] ?? true) === false || ($section['enabled'] ?? true) === false) {
            return '';
        }
        $rows = $section['rows'] ?? [];
        if (empty($rows) && !empty($section['columns']) && is_array($section['columns'])) {
            $rows = [['id' => ((string)($section['id'] ?? 'sec')) . '_row', 'columns' => $section['columns'], 'settings' => $section['settings'] ?? []]];
        }
        $style = $section['settings']['background'] ?? ($section['style']['background'] ?? 'transparent');
        $containerClass = !empty($section['settings']['full_width']) ? 'container--fluid' : 'container';

        $rowsHtml = '';
        foreach ($rows as $row) {
            $rowsHtml .= $this->renderRow($row, $contextData);
        }
        if (trim($rowsHtml) === '') {
            return '';
        }
        $sectionId = (string)($section['id'] ?? uniqid('sec_', false));
        return trim(\App\Core\FileLoader::capture('theme.default.ui.page_builder', [
            'builderMode' => 'section',
            'style' => $style,
            'sectionId' => $sectionId,
            'containerClass' => $containerClass,
            'rowsHtml' => $rowsHtml,
        ]));
    }

    public function renderRow(array $row, array $contextData = []): string
    {
        if (($row['visible'] ?? true) === false || ($row['settings']['visible'] ?? true) === false || ($row['enabled'] ?? true) === false) {
            return '';
        }
        $columns = $row['columns'] ?? [];
        $colCount = count($columns);
        $settings = $row['settings'] ?? [];

        $semanticGap = match ((string)($settings['gap'] ?? 'md')) {
            'none', '0' => 'builder-row--gap-0 gap-0',
            'sm', '3' => 'builder-row--gap-sm gap-3',
            'lg', '8' => 'builder-row--gap-lg gap-8',
            default => 'builder-row--gap-md gap-6',
        };
        $semanticAlign = match ((string)($settings['alignment'] ?? ($settings['align'] ?? 'stretch'))) {
            'start' => 'builder-row--align-start items-start',
            'center' => 'builder-row--align-center items-center',
            'end' => 'builder-row--align-end items-end',
            default => 'builder-row--align-stretch items-stretch',
        };
        $colGridPrefix = match (true) {
            $colCount === 2 => 'builder-row--cols-12 ',
            $colCount > 1 => "builder-row--cols-{$colCount} ",
            default => '',
        };
        $gridClass = "{$colGridPrefix}{$semanticGap} {$semanticAlign}";

        $columnsHtml = '';
        foreach ($columns as $index => $column) {
            $columnsHtml .= $this->renderColumn($column, $contextData, $colCount, $index);
        }
        if (trim($columnsHtml) === '') {
            return '';
        }
        $rowId = (string)($row['id'] ?? uniqid('row_', false));
        return trim(\App\Core\FileLoader::capture('theme.default.ui.page_builder', [
            'builderMode' => 'row',
            'gridClass' => $gridClass,
            'rowId' => $rowId,
            'columnsHtml' => $columnsHtml,
        ]));
    }

    public function renderColumn(array $column, array $contextData = [], int $colCount = 1, int $colIndex = 0): string
    {
        if (($column['visible'] ?? true) === false || ($column['settings']['visible'] ?? true) === false || ($column['enabled'] ?? true) === false) {
            return '';
        }
        $widgets = $column['widgets'] ?? ($column['components'] ?? []);
        $settings = $column['settings'] ?? [];
        $spanClass = '';
        $rawSpan = $settings['span'] ?? ($column['span'] ?? null);

        if ($rawSpan !== null && is_numeric($rawSpan)) {
            $span = max(1, min(12, (int)$rawSpan));
            $spanClass = "builder-column--span-{$span} lg:col-span-{$span}";
        } elseif ($colCount === 2) {
            $spanClass = $colIndex === 0 ? 'builder-column--span-8 lg:col-span-8' : 'builder-column--span-4 lg:col-span-4';
        }

        $spanWideClass = '';
        if (isset($settings['span_wide']) && is_numeric($settings['span_wide'])) {
            $spanWide = max(1, min(12, (int)$settings['span_wide']));
            $spanWideClass = "builder-column--span-wide-{$spanWide}";
        } elseif ($colCount === 2) {
            $spanWideClass = $colIndex === 0 ? 'builder-column--span-wide-9' : 'builder-column--span-wide-3';
        }

        $orderClass = '';
        if (isset($settings['order']) && is_numeric($settings['order'])) {
            $order = (int)$settings['order'];
            $orderClass = "builder-column--order-{$order}";
        }

        $alignClass = match ($settings['align'] ?? 'start') {
            'center' => 'builder-column--align-center',
            'end' => 'builder-column--align-end',
            default => 'builder-column--align-start',
        };

        $colClasses = trim("builder-column {$spanClass} {$spanWideClass} {$orderClass} {$alignClass}");

        $widgetsHtml = '';
        foreach ($widgets as $widget) {
            $widgetsHtml .= $this->renderWidget($widget, $contextData);
        }

        if (!empty($widgets) && trim($widgetsHtml) === '') {
            return '';
        }
        $colId = (string)($column['id'] ?? uniqid('col_', false));
        return trim(\App\Core\FileLoader::capture('theme.default.ui.page_builder', [
            'builderMode' => 'column',
            'colClasses' => $colClasses,
            'colId' => $colId,
            'widgetsHtml' => $widgetsHtml,
        ]));
    }

    public function renderWidget(array $widget, array $contextData = []): string
    {
        $componentName = (string)($widget['component'] ?? ($widget['name'] ?? ''));
        $props = is_array($widget['props'] ?? null) ? $widget['props'] : [];
        if (($widget['visible'] ?? true) === false || ($props['visible'] ?? true) === false || ($widget['enabled'] ?? true) === false || ($props['enabled'] ?? true) === false) {
            return '';
        }
        $widgetId = (string)($widget['id'] ?? uniqid('w_', false));
        $props['widget_id'] = $widgetId;
        $slots = array_merge($contextData, ['widget_id' => $widgetId]);

        $resolvedName = $this->registry->has($componentName)
            ? $componentName
            : ((str_contains($componentName, '-') && $this->registry->has(str_replace('-', '_', $componentName)))
                ? str_replace('-', '_', $componentName)
                : ((str_contains($componentName, '_') && $this->registry->has(str_replace('_', '-', $componentName)))
                    ? str_replace('_', '-', $componentName)
                    : null));

        $wrapWidget = static fn (string $out): string => trim($out) !== ''
            ? trim(\App\Core\FileLoader::capture('theme.default.ui.page_builder', [
                'builderMode' => 'widget',
                'widgetId' => $widgetId,
                'componentName' => $componentName,
                'rendered' => $out,
            ]))
            : '';

        if ($resolvedName === null) {
            if ($componentName === 'forum-overview' || $componentName === 'forum_overview') {
                $fallbackName = $this->registry->has('last-topics') ? 'last-topics' : ($this->registry->has('thread-list') ? 'thread-list' : null);
                if ($fallbackName !== null) {
                    return $wrapWidget($this->registry->render($fallbackName, $props, $slots));
                }
            }
            return $componentName !== '' ? $wrapWidget($this->registry->render($componentName, $props, $slots)) : '';
        }

        return $wrapWidget($this->registry->render($resolvedName, $props, $slots));
    }
}
