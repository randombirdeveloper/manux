<?php

declare(strict_types=1);

namespace App\View\PageBuilder;

use App\View\TemplateEngine;

class PageBuilderRenderer
{
    private PageBuilderEngine $builderEngine;
    private LayoutManager $layoutManager;
    private TemplateEngine $templateEngine;

    public function __construct(
        ?PageBuilderEngine $builderEngine = null,
        ?LayoutManager $layoutManager = null,
        ?TemplateEngine $templateEngine = null
    ) {
        $this->builderEngine = $builderEngine ?? new PageBuilderEngine();
        $this->layoutManager = $layoutManager ?? new LayoutManager();
        $this->templateEngine = $templateEngine ?? new TemplateEngine();
    }

    public function render(array $layoutData, string $slug = 'home', array $contextData = []): string
    {
        return $this->renderLayoutData($layoutData, $slug, $contextData, null);
    }

    public function renderLayoutData(array $layoutData, string $slug = 'home', array $contextData = [], ?string $layout = null): string
    {
        if ($slug === 'home') {
            $hasBottomStats = false;
            $hasOverviewRendered = false;
            foreach ($layoutData['sections'] as &$section) {
                if (($section['id'] ?? '') === 'sec-forum-stats') {
                    $hasBottomStats = true;
                    continue;
                }
                foreach ($section['rows'] as &$row) {
                    foreach ($row['columns'] as &$column) {
                        $colId = (string)($column['id'] ?? '');
                        $span = (int)($column['settings']['span'] ?? 12);
                        if (str_contains($colId, 'sidebar') || $span <= 6) {
                            $key = isset($column['widgets']) ? 'widgets' : 'components';
                            $column[$key] = array_values(array_filter($column[$key] ?? [],
                                static fn(array $widget): bool => ($widget['component'] ?? $widget['name'] ?? '') !== 'forum-stats'));
                        }

                        $wKey = isset($column['widgets']) ? 'widgets' : (isset($column['components']) ? 'components' : null);
                        if ($wKey !== null && !empty($column[$wKey])) {
                            $deduped = [];
                            foreach ($column[$wKey] as $w) {
                                $wName = $w['component'] ?? ($w['name'] ?? '');
                                if ($wName === 'forum-overview' || $wName === 'forum_overview') {
                                    if ($hasOverviewRendered) {
                                        continue;
                                    }
                                    $hasOverviewRendered = true;
                                }
                                $deduped[] = $w;
                            }
                            $column[$wKey] = $deduped;
                        }
                    }
                    unset($column);
                }
                unset($row);
            }
            unset($section);

            if (!$hasBottomStats) {
                $layoutData['sections'][] = [
                    'id' => 'sec-forum-stats',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-forum-stats',
                            'columns' => [
                                [
                                    'id' => 'col-forum-stats',
                                    'settings' => ['span' => 12],
                                    'widgets' => [
                                        [
                                            'id' => 'w-forum-stats',
                                            'component' => 'forum-stats',
                                            'props' => ['scope' => 'global', 'columns' => 4],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ];
            }
        }
        $slotName = "layout.{$slug}.lead";
        $hasOverviewWidget = $this->hasComponentInLayout($layoutData, 'forum-overview');

        $leadHtml = '';
        if (!$hasOverviewWidget && \App\View\SlotRegistry::hasSlot($slotName)) {
            $leadHtml = \App\View\SlotRegistry::render($slotName, $contextData);
        }

        $hasStatsWidget = $this->hasComponentInLayout($layoutData, 'forum-stats');
        $contextData['has_stats_rendered'] = $hasStatsWidget || !empty($contextData['has_stats_rendered']);

        $sections = $layoutData['sections'] ?? [];
        if (empty($sections)) {
            $contentHtml = $leadHtml !== '' ? "<div class='container my-6'>{$leadHtml}</div>" : '';
        } else {
            $contentHtml = '';
            foreach ($sections as $index => $section) {
                $contentHtml .= $this->builderEngine->renderSection($section, $contextData);
                if ($index === 0 && $leadHtml !== '') {
                    $contentHtml .= "<div class='container my-6'>{$leadHtml}</div>";
                }
            }
        }

        if ($layout === null) {
            return $contentHtml;
        }

        return $this->templateEngine->render('page-builder/page', array_merge($contextData, ['content' => $contentHtml]), $layout);
    }

    public function renderLayout(string $slug, array $contextData = [], ?string $layout = 'main'): string
    {
        $tenantId = (string)($contextData['tenant_id'] ?? ($_SESSION['tenant_id'] ?? 'default'));
        $saved = $this->layoutManager->getLayoutBySlug($slug, $tenantId);
        $layoutData = $saved ? $saved['layout_data'] : $this->layoutManager->getDefaultLayoutForPageType($slug);

        return $this->renderLayoutData($layoutData, $slug, $contextData, $layout);
    }

    public function renderPageType(
        string|PageType $pageType,
        array $contextData = [],
        ?string $specificKey = null,
        ?string $layout = 'main'
    ): string {
        $typeStr = $pageType instanceof PageType ? $pageType->value : (string)$pageType;
        $tenantId = (string)($contextData['tenant_id'] ?? ($_SESSION['tenant_id'] ?? 'default'));
        $themeName = $this->templateEngine->getThemeManager()->getActiveTheme();

        $resolved = $this->layoutManager->resolveLayout($typeStr, $specificKey, $tenantId, $themeName);
        $layoutData = $resolved ? $resolved['layout_data'] : $this->layoutManager->getDefaultLayoutForPageType($typeStr);

        return $this->renderLayoutData($layoutData, $typeStr, $contextData, $layout);
    }

    public function hasSavedLayout(string $slug, string $tenantId = 'default'): bool
    {
        $saved = $this->layoutManager->getLayoutBySlug($slug, $tenantId);
        return !empty($saved) && !empty($saved['layout_data']['sections']);
    }

    public function renderSavedSharedLayout(string $slug, array $contextData = [], string $tenantId = 'default'): ?string
    {
        $saved = $this->layoutManager->getLayoutBySlug($slug, $tenantId);
        if (empty($saved) || empty($saved['layout_data']['sections'])) {
            return null;
        }

        return $this->renderLayoutData($saved['layout_data'], $slug, $contextData, null);
    }

    private function hasComponentInLayout(array $layoutData, string $componentName): bool
    {
        $sections = $layoutData['sections'] ?? [];
        foreach ($sections as $section) {
            $rows = $section['rows'] ?? [];
            foreach ($rows as $row) {
                $columns = $row['columns'] ?? [];
                foreach ($columns as $column) {
                    $widgets = $column['widgets'] ?? ($column['components'] ?? []);
                    foreach ($widgets as $widget) {
                        $name = $widget['component'] ?? ($widget['name'] ?? '');
                        if ($name === $componentName) {
                            return true;
                        }
                    }
                }
            }
        }
        return false;
    }
}
