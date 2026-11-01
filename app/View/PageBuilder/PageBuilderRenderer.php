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
        $this->templateEngine = $templateEngine ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());
    }

    public function render(array $layoutData, string $slug = 'home', array $contextData = []): string
    {
        return $this->renderLayoutData($layoutData, $slug, $contextData, null);
    }

    public function renderLayoutData(array $layoutData, string $slug = 'home', array $contextData = [], ?string $layout = null): string
    {
        $tenantId = (string)($contextData['tenant_id'] ?? ($_SESSION['tenant_id'] ?? 'default'));
        $themeResolver = function_exists('app') && app()->has(\App\Services\ThemeResolutionService::class)
            ? app(\App\Services\ThemeResolutionService::class)
            : null;
        $schemaVersion = (int)($layoutData['schema_version'] ?? 1);
        $isV3 = $schemaVersion >= 3 || isset($layoutData['nodes']);

        $communityPosition = self::resolveCommunityPosition($layoutData, $contextData);
        if (!$isV3) {
            $isSidebar = $themeResolver !== null && $themeResolver->resolveLayout($tenantId)->isSidebar();
            if ($isSidebar || $communityPosition === 'bottom') {
                $layoutData = SidebarLayoutAdapter::adapt($layoutData, $communityPosition);
            }
        }

        if (!empty($layoutData['nodes'])) {
            $converted = \App\Modules\Experience\Domain\Model\LayoutDocumentV3::convertNodesToSections($layoutData['nodes']);
            if (!empty($converted)) {
                $layoutData['sections'] = $converted;
            }
        } else {
            $shellResolver = function_exists('app') && app()->has(\App\View\Shell\ForumShell::class) ? app(\App\View\Shell\ForumShell::class) : new \App\View\Shell\ForumShell();
            $previewData = $shellResolver->getPreviewTokenData();
            if ($previewData !== null) {
                $activeTheme = $this->templateEngine->getThemeManager()->getActiveTheme();
                $draftDoc = $shellResolver->resolveShellDocument($tenantId, $activeTheme, (int)$previewData['user_id'], true);
                $converted = \App\Modules\Experience\Domain\Model\LayoutDocumentV3::convertNodesToSections($draftDoc->nodes);
                if (!empty($converted)) {
                    $layoutData['sections'] = $converted;
                    $isV3 = true;
                }
            }
        }

        if ($slug === 'home' && !$isV3) {
            $hasBottomStats = false;
            $renderedSingletons = [];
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
                            $hasForumSidebar = false;
                            foreach ($column[$key] ?? [] as $wItem) {
                                if (($wItem['component'] ?? $wItem['name'] ?? '') === 'forum-sidebar') {
                                    $hasForumSidebar = true;
                                    break;
                                }
                            }
                            $column[$key] = array_values(array_filter(
                                $column[$key] ?? [],
                                static fn (array $widget): bool => ($widget['component'] ?? $widget['name'] ?? '') !== 'forum-stats'
                                    && (!$hasForumSidebar || ($widget['component'] ?? $widget['name'] ?? '') !== 'active-members')
                            ));
                        }

                        $wKey = isset($column['widgets']) ? 'widgets' : (isset($column['components']) ? 'components' : null);
                        if ($wKey !== null && !empty($column[$wKey])) {
                            $deduped = [];
                            foreach ($column[$wKey] as $w) {
                                $wName = (string)($w['component'] ?? ($w['name'] ?? ''));
                                if ($this->builderEngine->getRegistry()->isSingleton($wName)) {
                                    if (isset($renderedSingletons[$wName])) {
                                        continue;
                                    }
                                    $renderedSingletons[$wName] = true;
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
        } elseif ($isV3 && isset($layoutData['sections'])) {

            $renderedSingletons = [];
            foreach ($layoutData['sections'] as &$section) {
                foreach ($section['rows'] as &$row) {
                    foreach ($row['columns'] as &$column) {
                        $wKey = isset($column['widgets']) ? 'widgets' : (isset($column['components']) ? 'components' : null);
                        if ($wKey !== null && !empty($column[$wKey])) {
                            $hasForumSidebar = false;
                            foreach ($column[$wKey] as $wItem) {
                                if (($wItem['component'] ?? $wItem['name'] ?? '') === 'forum-sidebar') {
                                    $hasForumSidebar = true;
                                    break;
                                }
                            }
                            $deduped = [];
                            foreach ($column[$wKey] as $w) {
                                $wName = (string)($w['component'] ?? ($w['name'] ?? ''));
                                if ($hasForumSidebar && $wName === 'active-members') {
                                    continue;
                                }
                                if ($this->builderEngine->getRegistry()->isSingleton($wName)) {
                                    if (isset($renderedSingletons[$wName])) {
                                        continue;
                                    }
                                    $renderedSingletons[$wName] = true;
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
        }
        $slotName = "layout.{$slug}.lead";
        $excludedSlotOwners = [];
        if ($this->hasComponentInLayout($layoutData, 'forum-overview') || $this->hasComponentInLayout($layoutData, 'forum_overview')) {
            $excludedSlotOwners[] = 'forum_overview';
        }
        if ($this->hasComponentInLayout($layoutData, 'blog-slider') || $this->hasComponentInLayout($layoutData, 'blog_slider')) {
            $excludedSlotOwners[] = 'blog_slider';
            $excludedSlotOwners[] = 'blog';
        }

        $leadHtml = '';
        if (\App\View\SlotRegistry::hasSlot($slotName)) {
            $leadHtml = \App\View\SlotRegistry::renderFiltered($slotName, $contextData, $excludedSlotOwners);
        }

        $hasStatsWidget = $this->hasComponentInLayout($layoutData, 'forum-stats');
        $contextData['has_stats_rendered'] = $hasStatsWidget || !empty($contextData['has_stats_rendered']);

        $sections = $layoutData['sections'] ?? [];
        $leadBlockHtml = $leadHtml !== '' ? trim(\App\Core\FileLoader::capture('theme.default.ui.page_builder', ['builderMode' => 'lead', 'leadHtml' => $leadHtml])) : '';
        if (empty($sections)) {
            $contentHtml = $leadBlockHtml;
        } else {
            $contentHtml = '';
            foreach ($sections as $index => $section) {
                $contentHtml .= $this->builderEngine->renderSection($section, $contextData);
                if ($index === 0 && $leadBlockHtml !== '') {
                    $contentHtml .= $leadBlockHtml;
                }
            }
        }

        if ($layout === null) {
            return $contentHtml;
        }

        return $this->templateEngine->render('page-builder/page', array_merge($contextData, ['content' => $contentHtml, 'builder_page_slug' => $slug]), $layout);
    }

    public function renderLayout(string $slug, array $contextData = [], ?string $layout = 'main'): string
    {
        $tenantId = (string)($contextData['tenant_id'] ?? ($_SESSION['tenant_id'] ?? 'default'));
        $saved = $this->layoutManager->getLayoutBySlug($slug, $tenantId);
        $layoutData = $saved ? $saved['layout_data'] : $this->layoutManager->getDefaultLayoutForPageType($slug);

        return $this->renderLayoutData($layoutData, $slug, $contextData, $layout);
    }

    public function renderPageType(string|PageType $pageType, array $contextData = [], ?string $specificKey = null, ?string $layout = 'main'): string
    {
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

    public static function resolveCommunityPosition(array $layoutData, array $contextData = []): string
    {
        if (isset($_COOKIE['community_layout_position']) && in_array($_COOKIE['community_layout_position'], ['side', 'bottom'], true)) {
            return (string)$_COOKIE['community_layout_position'];
        }

        if (isset($contextData['community_position']) && in_array($contextData['community_position'], ['side', 'bottom'], true)) {
            return (string)$contextData['community_position'];
        }

        if (isset($layoutData['settings']['community_position']) && in_array($layoutData['settings']['community_position'], ['side', 'bottom'], true)) {
            return (string)$layoutData['settings']['community_position'];
        }

        if (isset($layoutData['settings']['community_layout_position']) && in_array($layoutData['settings']['community_layout_position'], ['side', 'bottom'], true)) {
            return (string)$layoutData['settings']['community_layout_position'];
        }

        return 'side';
    }
}
