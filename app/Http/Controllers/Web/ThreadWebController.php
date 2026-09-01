<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class ThreadWebController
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

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->em->findBy(Thread::class, [], ['id' => 'DESC'], 20);
        $html = $this->view->render('threads/index', [
            'threads' => $threads,
            'title' => $this->translator->trans('messages.forum_discussions'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread instanceof Thread) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $thread->views++;
        $this->em->save($thread);

        $posts = $this->em->findBy(Post::class, ['thread_id' => $id], ['id' => 'ASC']);
        $html = $this->view->render('threads/show', [
            'thread' => $thread,
            'posts' => $posts,
            'title' => $thread->title,
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $categories = $this->em->findAll(Category::class);
        $prefixes = $this->em->findAll(\App\Domain\Entities\ThreadPrefix::class);
        $html = $this->view->render('threads/create', [
            'categories' => $categories,
            'prefixes' => $prefixes,
            'title' => $this->translator->trans('messages.create_thread'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = trim((string)($body['title'] ?? ''));
        $content = trim((string)($body['content'] ?? ''));
        $categoryId = (int)($body['category_id'] ?? 1);

        if (empty($title) || empty($content)) {
            $categories = $this->em->findAll(Category::class);
            $prefixes = $this->em->findAll(\App\Domain\Entities\ThreadPrefix::class);
            $html = $this->view->render('threads/create', [
                'categories' => $categories,
                'prefixes' => $prefixes,
                'error' => $this->translator->trans('errors.validation_failed'),
                'title' => $this->translator->trans('messages.create_thread'),
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $thread = new Thread();
        $thread->title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $thread->content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
        $thread->category_id = $categoryId;
        $thread->user_id = 1;
        $thread->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $thread->created_at = date('Y-m-d H:i:s');
        $thread->is_pinned = !empty($body['is_pinned']);
        $thread->is_locked = !empty($body['is_locked']);

        $prefixId = isset($body['prefix_id']) && $body['prefix_id'] !== '' ? (int)$body['prefix_id'] : null;
        if ($prefixId !== null && $prefixId > 0) {
            $thread->prefix_id = $prefixId;
            $prefix = $this->em->find(\App\Domain\Entities\ThreadPrefix::class, $prefixId);
            if ($prefix instanceof \App\Domain\Entities\ThreadPrefix) {
                if (!empty($prefix->auto_lock)) {
                    $thread->is_locked = true;
                }
                if (!empty($prefix->auto_pin)) {
                    $thread->is_pinned = true;
                }
            }
        }

        $this->em->persist($thread);
        $this->em->flush();
        $threadId = (int)$thread->id;

        $redirectUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : "/threads/{$threadId}";
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread instanceof Thread) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $categories = $this->em->findAll(Category::class);
        $prefixes = $this->em->findAll(\App\Domain\Entities\ThreadPrefix::class);
        $html = $this->view->render('threads/edit', [
            'thread' => $thread,
            'categories' => $categories,
            'prefixes' => $prefixes,
            'title' => $this->translator->trans('admin.modules.topics.edit_topic'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread instanceof Thread) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], 'Thread not found');
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = trim((string)($body['title'] ?? ''));
        $content = trim((string)($body['content'] ?? ''));
        $categoryId = (int)($body['category_id'] ?? 1);

        if (!empty($title)) {
            $thread->title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
            $thread->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        }
        if (!empty($content)) {
            $thread->content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
        }
        $thread->category_id = $categoryId;
        $thread->prefix_id = isset($body['prefix_id']) && $body['prefix_id'] !== '' ? (int)$body['prefix_id'] : null;
        $thread->is_pinned = !empty($body['is_pinned']);
        $thread->is_locked = !empty($body['is_locked']);
        $thread->updated_at = date('Y-m-d H:i:s');

        $this->em->persist($thread);
        $this->em->flush();

        $redirectUrl = function_exists('route') ? route('threads.show', ['id' => $id]) : "/threads/{$id}";
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function storeReply(Psr7Request $request, int $threadId): Psr7Response
    {
        $thread = $this->em->find(Thread::class, $threadId);
        if (!$thread instanceof Thread) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->translator->trans('messages.thread_not_found'));
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $content = trim((string)($body['content'] ?? ''));

        if (!empty($content)) {
            $post = new Post();
            $post->thread_id = $threadId;
            $post->user_id = 1;
            $post->content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
            $post->created_at = date('Y-m-d H:i:s');
            $this->em->persist($post);
            $this->em->flush();
        }

        $redirectUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : "/threads/{$threadId}";
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }
}
