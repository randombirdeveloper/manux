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
        $page = max(1, (int)($request->getQueryParams()['page'] ?? 1));
        $threads = $this->threadProvider->getData(['limit' => 10, 'offset' => ($page - 1) * 10]);
        $hasMore = count($threads) === 10;
        if ($request->getAttribute('is_htmx', false) === true || strtolower($request->getHeaderLine('HX-Request')) === 'true') {
            $html = (new \App\View\TemplateEngine())->render('threads/page', [
                'threads' => $threads,
                'page' => $page,
                'hasMore' => $hasMore,
            ]);
            return new Psr7Response(200, [
                'Content-Type' => 'text/html; charset=utf-8',
                'HX-Push-Url' => '/?page=' . $page,
            ], $html);
        }

        $contextData = [
            'threads' => $threads,
            'categories' => $this->categoryProvider->getData(),
            'thread_page' => $page,
            'has_more_threads' => $hasMore,
        ];

        $html = $this->renderer->renderLayout('home', $contextData);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }
}
