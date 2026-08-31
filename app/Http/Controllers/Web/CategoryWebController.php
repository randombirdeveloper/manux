<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class CategoryWebController
{
    private EntityStoreInterface $em;
    private Translator $translator;
    private TemplateEngine $view;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Translator $translator = null,
        ?TemplateEngine $view = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->view = $view ?? app(TemplateEngine::class);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        
        $category = $this->em->find(Category::class, $id);
        if (!$category instanceof Category) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $threads = $this->em->findBy(Thread::class, ['category_id' => $id], ['id' => 'DESC']);
        $html = $this->view->render('categories/show', [
            'category' => $category,
            'threads' => $threads,
            'title' => $category->name,
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
