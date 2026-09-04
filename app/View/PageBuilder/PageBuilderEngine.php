<?php

declare(strict_types=1);

namespace App\View\PageBuilder;

use App\View\Components\ComponentRegistry;
use App\View\Components\Forum\CategoryListComponent;
use App\View\Components\Forum\PollWidgetComponent;
use App\View\Components\Forum\SearchBoxComponent;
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
            'category-list' => CategoryListComponent::class,
            'thread-list' => ThreadListComponent::class,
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
        if (empty($layoutData['sections'])) {
            return '';
        }

        $html = '';
        foreach ($layoutData['sections'] as $section) {
            $html .= $this->renderSection($section, $contextData);
        }

        return $html;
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
        $gridClass = $colCount > 1 ? "grid grid--responsive-{$colCount}" : "";

        $html = "<div class='builder-row {$gridClass} mb-4'>";
        foreach ($columns as $column) {
            $html .= $this->renderColumn($column, $contextData);
        }
        $html .= "</div>";

        return $html;
    }

    public function renderColumn(array $column, array $contextData = []): string
    {
        $widgets = $column['widgets'] ?? ($column['components'] ?? []);

        $html = "<div class='builder-column flex flex--col gap--sm'>";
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

        $component = $this->registry->get($componentName);
        if ($component === null) {
            return '';
        }

        return $component->render($props, $contextData);
    }
}
