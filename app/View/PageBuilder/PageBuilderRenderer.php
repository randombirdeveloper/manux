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

    public function renderLayout(string $slug, array $contextData = [], ?string $layout = 'main'): string
    {
        $saved = $this->layoutManager->getLayoutBySlug($slug);
        $layoutData = $saved ? $saved['layout_data'] : $this->layoutManager->getDefaultHomeLayout();

        $contentHtml = $this->builderEngine->renderPage($layoutData, $contextData);

        if ($layout === null) {
            return $contentHtml;
        }

        return $this->templateEngine->render('threads/index', ['content' => $contentHtml, 'threads' => []], $layout);
    }
}

