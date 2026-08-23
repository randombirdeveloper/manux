<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;
use App\View\ThemeManager;

class HomeController
{
    private EntityManager $em;
    private ThemeManager $themeManager;
    private TemplateEngine $templateEngine;
    private Translator $translator;

    public function __construct(
        ?EntityManager $em = null,
        ?ThemeManager $themeManager = null,
        ?TemplateEngine $templateEngine = null,
        ?Translator $translator = null
    ) {
        $this->em = $em ?? new EntityManager();
        $this->themeManager = $themeManager ?? new ThemeManager();
        $this->templateEngine = $templateEngine ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $categories = $this->em->findAll(Category::class);
        $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 10);

        $renderedHtml = $this->templateEngine->render(
            "<h1>" . $this->translator->trans('messages.welcome') . "</h1>" .
            "<p>Total Threads: " . count($threads) . " | Total Categories: " . count($categories) . "</p>"
        );

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $renderedHtml);
    }
}
