<?php

declare(strict_types=1);

namespace App\Plugins\PageBuilderPlugin\Controllers;

use App\Application\Contracts\EntityStoreInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\PageBuilderPlugin\Entities\CustomPage;
use App\Plugins\PageBuilderPlugin\Services\CustomPageRenderer;
use App\View\TemplateEngine;

class CustomPageWebController
{
    private EntityStoreInterface $em;
    private TemplateEngine $view;
    private CustomPageRenderer $renderer;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?TemplateEngine $view = null,
        ?CustomPageRenderer $renderer = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->renderer = $renderer ?? new CustomPageRenderer();
    }

    public function show(Psr7Request $request, string $slug): Psr7Response
    {
        $page = $this->em->findOneBy(CustomPage::class, ['slug' => $slug, 'is_published' => 1]);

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
