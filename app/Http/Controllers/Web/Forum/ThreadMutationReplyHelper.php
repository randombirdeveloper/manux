<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Forum;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\AcceptSolutionCommand;
use App\Cqrs\Commands\CreatePostCommand;
use App\Domain\Entities\Thread;
use App\Http\Helpers\WebAuthHelper;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Security\IdempotencyService;
use App\Services\PostPageResolver;
use App\Settings\SettingsSchemaManager;

final class ThreadMutationReplyHelper
{
    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly Translator $translator,
        private readonly CommandBus $commandBus,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?PrincipalAuthorizationInterface $authorization = null,
        private readonly ?SettingsSchemaManager $settings = null
    ) {
    }

    public function storeReply(Psr7Request $request, int $threadId): Psr7Response
    {
        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->translator->trans('messages.thread_not_found'));
        }

        if (!empty($thread->is_locked)) {
            return $this->handleLockedReply($request, $thread, $threadId);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $content = trim((string)($body['content'] ?? ''));
        if ($content === '') {
            $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json')
                || str_contains((string)$request->getHeaderLine('Content-Type'), 'application/json')
                || strtolower((string)$request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest';
            if ($isJson) {
                return new Psr7Response(422, ['Content-Type' => 'application/json; charset=utf-8'], (string)json_encode([
                    'success' => false,
                    'error' => $this->translator->trans('errors.content_required'),
                    'code' => 'content_required',
                    'data' => [
                        'code' => 'content_required',
                        'error' => $this->translator->trans('errors.content_required'),
                    ],
                ], JSON_UNESCAPED_UNICODE));
            }
            $_SESSION['flash_error'] = $this->translator->trans('errors.content_required');
            $redirectUrl = function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $threadId]);
            return new Psr7Response(302, ['Location' => $redirectUrl], '');
        }

        $idempotencyKey = $request->getHeaderLine('Idempotency-Key') ?: $request->getHeaderLine('X-Idempotency-Key');
        $tenantAttr = $request->getAttribute('tenant_id', 1);
        $tenantId = is_numeric($tenantAttr) ? (int)$tenantAttr : 1;
        $guestNickname = (string)$request->getAttribute('guest_nickname', '');
        $userId = $this->resolveUserId($request, $guestNickname);

        $idempotencyService = new IdempotencyService();
        if ($idempotencyKey !== '' && $userId > 0) {
            $existing = $idempotencyService->find($tenantId, $userId, $idempotencyKey);
            if ($existing !== null) {
                $location = (string)($existing['response_payload'] ?? '');
                $statusCode = (int)($existing['status_code'] ?? 302);
                return new Psr7Response($statusCode, ['Location' => $location], '');
            }
        }

        $command = new CreatePostCommand($threadId, $userId, $content, $userId <= 0 ? $guestNickname : null);
        $newPost = $this->commandBus->dispatch($command);
        $newPostId = is_object($newPost) && isset($newPost->id) ? (int)$newPost->id : 0;

        $targetPage = PostPageResolver::resolvePageForPost($threadId, $newPostId, $this->posts, $this->settings);
        $redirectUrl = function_exists('thread_url')
            ? thread_url($thread, ['page' => $targetPage], $newPostId > 0 ? 'post-' . $newPostId : null)
            : (route('threads.show', ['id' => $threadId]) . '?page=' . $targetPage . ($newPostId > 0 ? '#post-' . $newPostId : ''));

        if ($idempotencyKey !== '' && $userId > 0) {
            $idempotencyService->record($tenantId, $userId, $idempotencyKey, 'post', $newPostId, $redirectUrl, 302);
        }

        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function acceptSolution(Psr7Request $request, int $threadId, int $postId): Psr7Response
    {
        $userId = WebAuthHelper::resolveUserId();
        $thread = $this->threads->find($threadId);
        $isModerator = $this->authorization !== null && $this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE);
        if ($thread instanceof Thread && $thread->user_id !== $userId && !$isModerator) {
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $this->translator->trans('errors.forbidden'));
        }

        $this->commandBus->dispatch(new AcceptSolutionCommand($threadId, $postId, $userId, $isModerator));
        $_SESSION['flash_success'] = $this->translator->trans('threads.solution_accepted');
        $redirectUrl = function_exists('thread_url') && $thread instanceof Thread
            ? thread_url($thread, [], 'post-' . $postId)
            : route('threads.show', ['id' => $threadId]);
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    private function handleLockedReply(Psr7Request $request, Thread $thread, int $threadId): Psr7Response
    {
        $isJson = $request->getHeaderLine('Accept') === 'application/json'
            || str_contains((string)$request->getHeaderLine('Content-Type'), 'application/json')
            || strtolower((string)$request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest';
        if ($isJson) {
            return new Psr7Response(422, ['Content-Type' => 'application/json'], (string)json_encode([
                'error' => [
                    'code' => 'thread_locked',
                    'message' => $this->translator->trans('threads.locked_message'),
                ],
            ]));
        }
        $_SESSION['flash_error'] = $this->translator->trans('threads.locked_message');
        $redirectUrl = function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $threadId]);
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    private function resolveUserId(Psr7Request $request, string $guestNickname): int
    {
        $userId = WebAuthHelper::getUserId() ?? (int)$request->getAttribute('auth_user_id', 0);
        if ($userId <= 0 && ($guestNickname !== '' || (bool)$request->getAttribute('is_guest_access', false))) {
            return 0;
        }
        if ($userId <= 0) {
            return WebAuthHelper::resolveUserId();
        }
        return $userId;
    }
}
