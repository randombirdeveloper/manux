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
        $slotName = "layout.{$slug}.lead";
        $hasOverviewWidget = $this->hasComponentInLayout($layoutData, 'forum-overview');

        $leadHtml = '';
        if (!$hasOverviewWidget && \App\View\SlotRegistry::hasSlot($slotName)) {
            $leadHtml = \App\View\SlotRegistry::render($slotName, $contextData);
        }

        $sections = $layoutData['sections'] ?? [];
        if (empty($sections)) {
            $contentHtml = $leadHtml;
        } else {
            $contentHtml = '';
            foreach ($sections as $index => $section) {
                $contentHtml .= $this->builderEngine->renderSection($section, $contextData);
                if ($index === 0 && $leadHtml !== '') {
                    $contentHtml .= $leadHtml;
                }
            }
        }

        if ($layout === null) {
            return $contentHtml;
        }

        return $this->templateEngine->render('threads/index', ['content' => $contentHtml, 'threads' => []], $layout);
    }

    public function renderLayout(string $slug, array $contextData = [], ?string $layout = 'main'): string
    {
        $saved = $this->layoutManager->getLayoutBySlug($slug);
        $layoutData = $saved ? $saved['layout_data'] : $this->layoutManager->getDefaultHomeLayout();

        return $this->renderLayoutData($layoutData, $slug, $contextData, $layout);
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

