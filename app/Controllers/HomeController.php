<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class HomeController
{
    private EntityStoreInterface $em;
    private TemplateEngine $templateEngine;
    private Translator $translator;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?TemplateEngine $templateEngine = null,
        ?Translator $translator = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->templateEngine = $templateEngine ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $categories = $this->em->findAll(Category::class);
        $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 10);

        $html = $this->templateEngine->render('threads/index', [
            'threads' => $threads,
            'categories' => $categories,
            'title' => $this->translator->trans('messages.welcome'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}

