<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class ThreadController
{
    private EntityManager $em;
    private Translator $translator;
    private TemplateEngine $view;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null, ?TemplateEngine $view = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
        $this->view = $view ?? new TemplateEngine();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 20);
        $html = $this->view->render('threads/index', ['threads' => $threads, 'title' => $this->translator->trans('messages.forum_discussions')], 'layouts/main');
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {

        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            return new Psr7Response(404, ['Content-Type' => 'text/html'], "<h1>{$notFoundMsg}</h1>");
        }

        $posts = $this->em->findBy(Post::class, ['thread_id' => $id], ['id' => 'ASC']);
        $html = $this->view->render('threads/show', ['thread' => $thread, 'posts' => $posts, 'title' => $thread->title], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}

