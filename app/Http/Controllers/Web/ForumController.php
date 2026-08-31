<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\DataBinding\CategoryDataProvider;
use App\View\DataBinding\ThreadDataProvider;
use App\View\PageBuilder\PageBuilderRenderer;

class ForumController
{
    private PageBuilderRenderer $renderer;
    private ThreadDataProvider $threadProvider;
    private CategoryDataProvider $categoryProvider;

    public function __construct(
        ?PageBuilderRenderer $renderer = null,
        ?ThreadDataProvider $threadProvider = null,
        ?CategoryDataProvider $categoryProvider = null
    ) {
        $this->renderer = $renderer ?? app(PageBuilderRenderer::class);
        $this->threadProvider = $threadProvider ?? app(ThreadDataProvider::class);
        $this->categoryProvider = $categoryProvider ?? app(CategoryDataProvider::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $contextData = [
            'threads' => $this->threadProvider->getData(['limit' => 10]),
            'categories' => $this->categoryProvider->getData(),
        ];

        $html = $this->renderer->renderLayout('home', $contextData);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }
}

