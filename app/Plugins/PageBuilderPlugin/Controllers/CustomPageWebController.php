<?php

declare(strict_types=1);

namespace App\Plugins\PageBuilderPlugin\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Experience\Domain\Repository\CustomPageRepositoryInterface;
use App\Plugins\PageBuilderPlugin\Entities\CustomPage;
use App\Plugins\PageBuilderPlugin\Services\CustomPageRenderer;
use App\View\TemplateEngine;

class CustomPageWebController
{
    private CustomPageRepositoryInterface $pages;
    private TemplateEngine $view;
    private CustomPageRenderer $renderer;

    public function __construct(
        ?CustomPageRepositoryInterface $pages = null,
        ?TemplateEngine $view = null,
        ?CustomPageRenderer $renderer = null
    ) {
        $this->pages = $pages ?? app(CustomPageRepositoryInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->renderer = $renderer ?? new CustomPageRenderer();
    }

    public function show(Psr7Request $request, string $slug): Psr7Response
    {
        $page = $this->pages->findPublishedBySlug($slug);

        if (!$page instanceof CustomPage) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->view->render('errors/404', [
                'message' => __('errors.page_not_found'),
            ], 'layouts/app'));
        }

        $pageContent = $this->renderer->renderPage($page);

        $html = $this->view->render('pages/show', [
            'pageTitle' => $page->meta_title ?: $page->title,
            'metaDescription' => $page->meta_description,
            'metaKeywords' => $page->meta_keywords,
            'page' => $page,
            'pageContent' => $pageContent,
        ], 'layouts/app');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
