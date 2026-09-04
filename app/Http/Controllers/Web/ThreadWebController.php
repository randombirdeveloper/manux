<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\AcceptSolutionCommand;
use App\Domain\Entities\Thread;
use App\Http\Helpers\WebAuthHelper;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Plugins\AiAssistantPlugin\Repositories\AiSummaryRepositoryInterface;
use App\View\TemplateEngine;

class ThreadWebController
{
    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly Translator $translator,
        private readonly TemplateEngine $view,
        private readonly CommandBus $commandBus,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?ThreadPrefixRepositoryInterface $prefixes = null,
        private readonly ?AiSummaryRepositoryInterface $aiSummaries = null,
        private readonly ?PostReactionRepositoryInterface $reactions = null
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->threads->findBy([], ['id' => 'DESC'], 20);
        $html = $this->view->render('threads/index', [
            'threads' => $threads,
            'title' => $this->translator->trans('messages.forum_discussions'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->threads->find($id);
        if (!$thread instanceof Thread) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $thread = $this->commandBus->dispatch(new RecordThreadViewCommand($id));
        assert($thread instanceof Thread);

        $posts = $this->posts?->findBy(['thread_id' => $id], ['id' => 'ASC']) ?? [];
        usort($posts, static fn(object $left, object $right): int => (int)($right->is_solution ?? false) <=> (int)($left->is_solution ?? false));
        $userId = isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0 ? (int)$_SESSION['user_id'] : null;
        $tenantId = (int)$request->getAttribute('tenant_id', 1);
        $postIds = array_map(static fn(object $p): int => (int)($p->id ?? 0), $posts);
        $reactionsMap = $this->reactions?->summariesForPosts($tenantId, $postIds, $userId > 0 ? $userId : null) ?? [];

        $html = $this->view->render('threads/show', [
            'thread' => $thread,
            'posts' => $posts,
            'reactions' => $reactionsMap,
            'aiSummary' => $this->aiSummaries?->findByThreadId($id),
            'aiEnabled' => (bool)(new \App\Settings\SettingsSchemaManager())->getSetting('ai_enabled', (require dirname(__DIR__, 4) . '/config/ai.php')['enabled'] ?? false),
            'title' => $thread->title,
        ], $request->getAttribute('is_htmx', false) === true || strtolower($request->getHeaderLine('HX-Request')) === 'true' ? null : 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $categories = $this->categories?->findAll() ?? [];
        $prefixes = $this->prefixes?->findAll() ?? [];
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
        $prefixId = isset($body['prefix_id']) && $body['prefix_id'] !== '' ? (int)$body['prefix_id'] : null;

        if ($title === '' || $content === '') {
            $categories = $this->categories?->findAll() ?? [];
            $prefixes = $this->prefixes?->findAll() ?? [];
            $html = $this->view->render('threads/create', [
                'categories' => $categories,
                'prefixes' => $prefixes,
                'error' => $this->translator->trans('errors.validation_failed'),
                'title' => $this->translator->trans('messages.create_thread'),
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $thread = $this->commandBus->dispatch(new CreateThreadCommand(
            $categoryId,
            WebAuthHelper::resolveUserId(),
            $title,
            $content,
            $prefixId
        ));
        assert($thread instanceof Thread);
        $threadId = (int)($thread->id ?? 0);

        $redirectUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : "/threads/{$threadId}";
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function edit(Psr7Request $request, int $id): Psr7Response
    {
        $thread = $this->threads->find($id);
        if (!$thread instanceof Thread) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $categories = $this->categories?->findAll() ?? [];
        $prefixes = $this->prefixes?->findAll() ?? [];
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
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = trim((string)($body['title'] ?? ''));
        $content = trim((string)($body['content'] ?? ''));
        $categoryId = (int)($body['category_id'] ?? 1);
        $prefixId = isset($body['prefix_id']) && $body['prefix_id'] !== '' ? (int)$body['prefix_id'] : null;

        $this->commandBus->dispatch(new UpdateThreadCommand(
            $id,
            WebAuthHelper::resolveUserId(),
            $categoryId,
            $title,
            $content,
            $prefixId,
            !empty($body['is_pinned']),
            !empty($body['is_locked'])
        ));

        $redirectUrl = function_exists('route') ? route('threads.show', ['id' => $id]) : "/threads/{$id}";
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function storeReply(Psr7Request $request, int $threadId): Psr7Response
    {
        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->translator->trans('messages.thread_not_found'));
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $content = trim((string)($body['content'] ?? ''));

        if (!empty($content)) {
            $command = new CreatePostCommand($threadId, WebAuthHelper::resolveUserId(), $content);
            $this->commandBus->dispatch($command);
        }

        $redirectUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : "/threads/{$threadId}";
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function acceptSolution(Psr7Request $request, int $threadId, int $postId): Psr7Response
    {
        $this->commandBus->dispatch(new AcceptSolutionCommand($threadId, $postId, WebAuthHelper::resolveUserId()));
        $_SESSION['flash_success'] = $this->translator->trans('threads.solution_accepted');
        return new Psr7Response(302, ['Location' => route('threads.show', ['id' => $threadId])], '');
    }
}
