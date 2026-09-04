<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\View\TemplateEngine;

class HomeController
{
    private CategoryRepositoryInterface $categories;
    private ThreadRepositoryInterface $threads;
    private TemplateEngine $templateEngine;
    private Translator $translator;

    public function __construct(
        ?CategoryRepositoryInterface $categories = null,
        ?ThreadRepositoryInterface $threads = null,
        ?TemplateEngine $templateEngine = null,
        ?Translator $translator = null
    ) {
        $this->categories = $categories ?? app(CategoryRepositoryInterface::class);
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
        $this->templateEngine = $templateEngine ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $categories = $this->categories->findAll();
        $threads = $this->threads->findLatest(10);

        $html = $this->templateEngine->render('threads/index', [
            'threads' => $threads,
            'categories' => $categories,
            'title' => $this->translator->trans('messages.welcome'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
