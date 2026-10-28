<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Forum;

use App\Application\Contracts\ContentAccessConstraintInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Contracts\Attachment\AttachmentServiceInterface;
use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Domain\Entities\Thread;
use App\Http\Helpers\WebAuthHelper;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Security\IdempotencyService;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class ThreadMutationController
{
    private readonly ?AttachmentServiceInterface $attachmentService;
    private readonly ThreadMutationAttachmentHelper $attachmentHelper;
    private readonly ThreadMutationReplyHelper $replyHelper;
    private readonly ThreadMutationViewRenderer $viewRenderer;

    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly Translator $translator,
        private readonly TemplateEngine $view,
        private readonly CommandBus $commandBus,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?ThreadPrefixRepositoryInterface $prefixes = null,
        private readonly ?PrincipalAuthorizationInterface $authorization = null,
        private readonly ?SettingsSchemaManager $settings = null,
        ?AttachmentServiceInterface $attachmentService = null,
        ThreadMutationAttachmentHelper $attachmentHelper = new ThreadMutationAttachmentHelper(),
        ?ThreadMutationReplyHelper $replyHelper = null,
        ?ThreadMutationViewRenderer $viewRenderer = null
    ) {
        $this->attachmentService = $attachmentService ?? (Container::getInstance()->has(AttachmentServiceInterface::class) ? Container::getInstance()->get(AttachmentServiceInterface::class) : null);
        $this->attachmentHelper = $attachmentHelper;
        $this->replyHelper = $replyHelper !== null ? $replyHelper : new ThreadMutationReplyHelper(
            $threads,
            $translator,
            $commandBus,
            $posts,
            $authorization,
            $settings
        );
        $this->viewRenderer = $viewRenderer !== null ? $viewRenderer : new ThreadMutationViewRenderer(
            $view,
            $translator,
            $categories,
            $prefixes,
            $threads
        );
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $categories = $this->categories?->findBy(['is_active' => 1]) ?? [];
        $categoryId = (int)($request->getQueryParams()['category_id'] ?? 0);
        $roleId = (int)$request->getAttribute('auth_role_id', 0);
        $prefixes = $this->viewRenderer->resolvePrefixes($categoryId, $roleId);
        $attachmentSettings = $this->attachmentHelper->getAttachmentSettings($this->settings);

        $isGuest = $this->isGuestRequest($request);
        $guestNickname = (string)$request->getAttribute('guest_nickname', '');
        $guestNicknameRequired = (bool)$request->getAttribute('guest_nickname_required', false);

        $oldInput = is_array($_SESSION['old_input'] ?? null) ? $_SESSION['old_input'] : [];
        unset($_SESSION['old_input']);
        $flashError = isset($_SESSION['flash_error']) ? (string)$_SESSION['flash_error'] : null;
        unset($_SESSION['flash_error']);

        $oldTitle = (string)($oldInput['title'] ?? '');
        $oldContent = (string)($oldInput['content'] ?? '');
        $oldCatId = isset($oldInput['category_id']) && (int)$oldInput['category_id'] > 0
            ? (int)$oldInput['category_id']
            : ($categoryId > 0 ? $categoryId : null);
        $oldPrefixId = isset($oldInput['prefix_id']) && (int)$oldInput['prefix_id'] > 0
            ? (int)$oldInput['prefix_id']
            : null;
        if (!empty($oldInput['guest_nickname'])) {
            $guestNickname = (string)$oldInput['guest_nickname'];
        }

        $html = $this->view->render('threads/create', [
            'categories' => $categories,
            'prefixes' => $prefixes,
            'title' => $this->translator->trans('messages.create_thread'),
            'oldTitle' => $oldTitle !== '' ? $oldTitle : null,
            'oldContent' => $oldContent !== '' ? $oldContent : null,
            'oldCategoryId' => $oldCatId,
            'oldPrefixId' => $oldPrefixId,
            'attachmentSettings' => $attachmentSettings,
            'isGuest' => $isGuest,
            'guestNickname' => $guestNickname,
            'guestNicknameRequired' => $guestNicknameRequired,
            'error' => $flashError,
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = trim((string)($body['title'] ?? ''));
        $content = trim((string)($body['content'] ?? ''));
        $categoryId = (int)($body['category_id'] ?? 0);
        $prefixId = isset($body['prefix_id']) && $body['prefix_id'] !== '' ? (int)$body['prefix_id'] : null;

        if ($title === '' || !$this->hasMeaningfulContent($content) || $categoryId <= 0) {
            if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return new Psr7Response(422, ['Content-Type' => 'application/json; charset=utf-8'], (string)json_encode([
                    'success' => false,
                    'error' => $this->translator->trans('errors.validation_failed'),
                ], JSON_UNESCAPED_UNICODE));
            }
            return $this->viewRenderer->renderStoreValidationFailure($request, $title, $content, $categoryId, $prefixId);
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

        $thread = $this->commandBus->dispatch(new CreateThreadCommand(
            $categoryId,
            $userId,
            $title,
            $content,
            null,
            $prefixId,
            false,
            null,
            $userId <= 0 ? $guestNickname : null
        ));
        if (!$thread instanceof Thread) {
            throw new \RuntimeException((string)__('messages.error.thread_create_failed'));
        }
        $threadId = (int)($thread->id ?? 0);

        $this->attachmentHelper->markAdultIfApplicable($threadId, $body, $userId);
        $this->attachmentHelper->processAttachments($body, $request, $userId, $threadId, $this->attachmentService);

        $redirectUrl = function_exists('thread_url')
            ? thread_url($threadId)
            : route('threads.show', ['id' => $threadId]);
        if ($idempotencyKey !== '' && $userId > 0) {
            $idempotencyService->record($tenantId, $userId, $idempotencyKey, 'thread', $threadId, $redirectUrl, 302);
        }
        if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            return new Psr7Response(201, ['Content-Type' => 'application/json; charset=utf-8'], (string)json_encode([
                'success' => true,
                'thread_id' => $threadId,
                'redirect_url' => $redirectUrl,
            ], JSON_UNESCAPED_UNICODE));
        }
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

        $userId = (int)$request->getAttribute('user_id', (int)$request->getAttribute('auth_user_id', 0)) ?: WebAuthHelper::resolveUserId();
        $canManage = $this->authorization !== null && (
            $this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_EDIT_ANY)
            || $this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE)
        );
        if ($userId <= 0 || ((int)$thread->user_id !== $userId && !$canManage)) {
            $html = $this->view->render('errors/403', ['message' => $this->translator->trans('errors.forbidden')], 'layouts/main');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $categories = $this->categories?->findBy(['is_active' => 1]) ?? [];
        $catId = (int)$thread->category_id;
        $roleId = (int)$request->getAttribute('auth_role_id', 0);
        $prefixes = $this->viewRenderer->resolvePrefixes($catId, $roleId);

        $threadAttachments = $this->attachmentService !== null ? $this->attachmentService->getAttachmentsForThreadActive($id) : [];
        $attachmentSettings = $this->attachmentHelper->getAttachmentSettings($this->settings);

        $isAdult = false;
        if (Container::getInstance()->has(ContentAccessConstraintInterface::class)) {
            $contentAccess = Container::getInstance()->get(ContentAccessConstraintInterface::class);
            $isAdult = $contentAccess->isThreadAdult($id);
        }

        $html = $this->view->render('threads/edit', [
            'thread' => $thread,
            'categories' => $categories,
            'prefixes' => $prefixes,
            'title' => $this->translator->trans('admin.modules.topics.edit_topic'),
            'threadAttachments' => $threadAttachments,
            'attachmentSettings' => $attachmentSettings,
            'isAdult' => $isAdult,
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

        if ($title === '' || $content === '') {
            return $this->viewRenderer->renderUpdateValidationFailure($request, $id, $title, $content, $categoryId, $prefixId);
        }

        $userId = WebAuthHelper::resolveUserId();
        $existingThread = $this->threads->find($id);
        $isPinned = array_key_exists('is_pinned', $body) ? !empty($body['is_pinned']) : ($existingThread instanceof Thread && $existingThread->is_pinned);
        $isLocked = array_key_exists('is_locked', $body) ? !empty($body['is_locked']) : ($existingThread instanceof Thread && $existingThread->is_locked);
        $this->commandBus->dispatch(new UpdateThreadCommand(
            $id,
            $userId,
            $categoryId,
            $title,
            $content,
            $prefixId,
            $isPinned,
            $isLocked
        ));

        $this->attachmentHelper->processAttachments($body, $request, $userId, $id, $this->attachmentService);

        if (array_key_exists('is_adult', $body) || isset($body['title'])) {
            $this->attachmentHelper->markAdultIfApplicable($id, $body, $userId);
        }

        $updatedThread = $this->threads->find($id);
        $redirectUrl = function_exists('thread_url') && $updatedThread instanceof Thread
            ? thread_url($updatedThread)
            : route('threads.show', ['id' => $id]);
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function storeReply(Psr7Request $request, int $threadId): Psr7Response
    {
        return $this->replyHelper->storeReply($request, $threadId);
    }

    public function acceptSolution(Psr7Request $request, int $threadId, int $postId): Psr7Response
    {
        return $this->replyHelper->acceptSolution($request, $threadId, $postId);
    }

    private function resolveUserId(Psr7Request $request, string $guestNickname): int
    {
        $userId = WebAuthHelper::getUserId() ?? (int)$request->getAttribute('auth_user_id', 0);
        if ($userId <= 0 && ($guestNickname !== '' || (bool)$request->getAttribute('is_guest_access', false))) {
            return 0;
        }
        return $userId <= 0 ? WebAuthHelper::resolveUserId() : $userId;
    }

    private function isGuestRequest(Psr7Request $request): bool
    {
        return (int)$request->getAttribute('auth_user_id', 0) <= 0
            && ((bool)$request->getAttribute('is_guest_access', false) || WebAuthHelper::getUserId() === null);
    }

    private function hasMeaningfulContent(string $content): bool
    {
        $text = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\s]+/u', '', html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '';
        return $text !== '';
    }
}
