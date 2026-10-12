<?php

declare(strict_types=1);

namespace App\View\PageBuilder;

use App\View\Components\ComponentRegistry;
use App\View\Components\Forum\ActiveMembersComponent;
use App\View\Components\Forum\AnnouncementComponent;
use App\View\Components\Forum\BreadcrumbComponent;
use App\View\Components\Forum\CategoryHeaderComponent;
use App\View\Components\Forum\CategoryListComponent;
use App\View\Components\Forum\FooterComponent;
use App\View\Components\Forum\ForumStatsComponent;
use App\View\Components\Forum\HeaderComponent;
use App\View\Components\Forum\LastTopicsComponent;
use App\View\Components\Forum\LeaderboardComponent;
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
        if (function_exists('app') && app()->hasBindingOrInstance(ComponentRegistry::class)) {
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
            'last-topics' => LastTopicsComponent::class,
            'pinned-threads' => PinnedThreadsComponent::class,
            'post-list' => PostListComponent::class,
            'reply-editor' => ReplyEditorComponent::class,
            'forum-stats' => ForumStatsComponent::class,
            'announcement' => AnnouncementComponent::class,
            'active-members' => ActiveMembersComponent::class,
            'search-box' => SearchBoxComponent::class,
            'poll-widget' => PollWidgetComponent::class,
            'leaderboard' => LeaderboardComponent::class,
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
        if (($section['settings']['visible'] ?? true) === false) {
            return '';
        }
        $rows = $section['rows'] ?? [];
        $style = $section['settings']['background'] ?? 'transparent';
        $fullWidth = !empty($section['settings']['full_width']);
        $containerClass = $fullWidth ? 'container--fluid' : 'container';

        $rowsHtml = '';
        foreach ($rows as $row) {
            $rowsHtml .= $this->renderRow($row, $contextData);
        }

        if (trim($rowsHtml) === '') {
            return '';
        }

        $sectionId = (string)($section['id'] ?? uniqid('sec_', false));
        return "<section class='builder-section builder-section--bg-{$style}' data-builder-section='{$sectionId}'><div class='{$containerClass}'>{$rowsHtml}</div></section>";
    }

    public function renderRow(array $row, array $contextData = []): string
    {
        if (($row['settings']['visible'] ?? true) === false) {
            return '';
        }
        $columns = $row['columns'] ?? [];
        $colCount = count($columns);
        $settings = $row['settings'] ?? [];

        $gapSetting = (string)($settings['gap'] ?? 'md');
        $semanticGap = match ($gapSetting) {
            'none', '0' => 'builder-row--gap-0 gap-0',
            'sm', '3' => 'builder-row--gap-sm gap-3',
            'lg', '8' => 'builder-row--gap-lg gap-8',
            default => 'builder-row--gap-md gap-6',
        };

        $alignSetting = (string)($settings['alignment'] ?? ($settings['align'] ?? 'stretch'));
        $semanticAlign = match ($alignSetting) {
            'start' => 'builder-row--align-start items-start',
            'center' => 'builder-row--align-center items-center',
            'end' => 'builder-row--align-end items-end',
            default => 'builder-row--align-stretch items-stretch',
        };

        if ($colCount === 2) {
            $gridClass = "builder-row--cols-12 {$semanticGap} {$semanticAlign}";
        } elseif ($colCount === 3) {
            $gridClass = "builder-row--cols-3 {$semanticGap} {$semanticAlign}";
        } elseif ($colCount === 4) {
            $gridClass = "builder-row--cols-4 {$semanticGap} {$semanticAlign}";
        } elseif ($colCount > 1) {
            $gridClass = "builder-row--cols-{$colCount} {$semanticGap} {$semanticAlign}";
        } else {
            $gridClass = "{$semanticGap} {$semanticAlign}";
        }

        $columnsHtml = '';
        foreach ($columns as $index => $column) {
            $columnsHtml .= $this->renderColumn($column, $contextData, $colCount, $index);
        }

        if (trim($columnsHtml) === '') {
            return '';
        }

        $rowId = (string)($row['id'] ?? uniqid('row_', false));
        return "<div class='builder-row {$gridClass}' data-builder-row='{$rowId}'>{$columnsHtml}</div>";
    }

    public function renderColumn(array $column, array $contextData = [], int $colCount = 1, int $colIndex = 0): string
    {
        if (($column['settings']['visible'] ?? true) === false) {
            return '';
        }
        $widgets = $column['widgets'] ?? ($column['components'] ?? []);
        $settings = $column['settings'] ?? [];
        $spanClass = '';

        if (isset($settings['span']) && is_numeric($settings['span'])) {
            $span = max(1, min(12, (int)$settings['span']));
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
        return "<div class='{$colClasses}' data-shell-container='{$colId}' data-builder-col='{$colId}'>{$widgetsHtml}</div>";
    }

    public function renderWidget(array $widget, array $contextData = []): string
    {
        $componentName = $widget['component'] ?? ($widget['name'] ?? '');
        $props = $widget['props'] ?? [];
        if (($props['visible'] ?? true) === false) {
            return '';
        }
        $widgetId = (string)($widget['id'] ?? uniqid('w_', false));
        $props['widget_id'] = $widgetId;

        $component = $this->registry->get($componentName)
            ?? (str_contains($componentName, '-') ? $this->registry->get(str_replace('-', '_', $componentName)) : null)
            ?? (str_contains($componentName, '_') ? $this->registry->get(str_replace('_', '-', $componentName)) : null);

        if ($component === null) {
            if ($componentName === 'forum-overview' || $componentName === 'forum_overview') {
                $fallback = $this->registry->get('last-topics') ?? $this->registry->get('thread-list');
                if ($fallback !== null) {
                    $out = $fallback->render($props, array_merge($contextData, ['widget_id' => $widgetId]));
                    return trim($out) !== '' ? "<div class='builder-widget-wrapper' data-shell-widget='{$widgetId}' data-widget-id='{$widgetId}' data-component='{$componentName}'>{$out}</div>" : '';
                }
            }
            return '';
        }

        $rendered = $component->render($props, array_merge($contextData, ['widget_id' => $widgetId]));
        return trim($rendered) !== ''
            ? "<div class='builder-widget-wrapper' data-shell-widget='{$widgetId}' data-widget-id='{$widgetId}' data-component='{$componentName}'>{$rendered}</div>"
            : '';
    }
}
