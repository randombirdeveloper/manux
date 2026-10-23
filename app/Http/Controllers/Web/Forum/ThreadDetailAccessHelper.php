<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Forum;

use App\Application\Contracts\ContentAccessConstraintInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\RbacEngine;
use App\Core\Container;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Services\ThreadSlugService;
use App\Services\ThreadUrlGenerator;
use App\View\TemplateEngine;
use App\View\ThemeCustomizer;

final class ThreadDetailAccessHelper
{
    public function findActiveThread(ThreadRepositoryInterface $threads, string $rawParam): ?Thread
    {
        $threadId = ThreadSlugService::extractId($rawParam);
        if ($threadId !== null && $threadId > 0) {
            $candidate = $threads->find($threadId);
            if ($candidate instanceof Thread && $candidate->deleted_at === null) {
                return $candidate;
            }
        }

        if ($rawParam !== '') {
            $candidate = $threads->findBySlug($rawParam);
            if ($candidate instanceof Thread && $candidate->deleted_at === null) {
                return $candidate;
            }
        }

        if (preg_match('/(\d+)/', $rawParam, $matches)) {
            $candidate = $threads->find((int)$matches[1]);
            if ($candidate instanceof Thread && $candidate->deleted_at === null) {
                return $candidate;
            }
        }

        return null;
    }

    public function resolveContentDenialResponse(int $currentUserId, int $threadId, Thread $thread, TemplateEngine $view): ?Psr7Response
    {
        if (!Container::getInstance()->has(ContentAccessConstraintInterface::class)) {
            return null;
        }

        $contentAccess = Container::getInstance()->get(ContentAccessConstraintInterface::class);
        $denialReason = $contentAccess->getAccessDenialReason($currentUserId, $threadId);
        if ($denialReason === null) {
            return null;
        }

        $html = $view->render('threads/restricted', ['reason' => $denialReason, 'thread' => $thread], 'layouts/main');
        return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function resolveCanonicalRedirect(Psr7Request $request, Thread $thread): array
    {
        $isHistoryRestore = (bool)$request->getAttribute('is_history_restore', false)
            || strtolower($request->getHeaderLine('HX-History-Restore-Request')) === 'true';
        $isBoosted = (bool)$request->getAttribute('is_boosted', false)
            || strtolower($request->getHeaderLine('HX-Boosted')) === 'true'
            || $isHistoryRestore;
        $isHtmxPartial = ((bool)$request->getAttribute('is_htmx', false) || strtolower($request->getHeaderLine('HX-Request')) === 'true') && !$isBoosted;

        $canonicalUrl = ThreadUrlGenerator::url($thread);
        $canonicalPath = (string)parse_url($canonicalUrl, PHP_URL_PATH);
        $requestPath = (string)parse_url((string)$request->getUri(), PHP_URL_PATH);

        $redirectResponse = null;
        if (!$isHtmxPartial && rtrim($requestPath, '/') !== rtrim($canonicalPath, '/')) {
            $queryParams = $request->getQueryParams();
            $targetUrl = $canonicalUrl;
            if (!empty($queryParams)) {
                $separator = str_contains($targetUrl, '?') ? '&' : '?';
                $targetUrl .= $separator . http_build_query($queryParams);
            }
            $redirectResponse = new Psr7Response(301, ['Location' => $targetUrl], '');
        }

        return [$canonicalUrl, $isHtmxPartial, $redirectResponse];
    }

    public function canAccessPrivateThread(Thread $thread, ?PrincipalAuthorizationInterface $authorization, int $currentUserId): bool
    {
        if (empty($thread->is_private)) {
            return true;
        }

        if ($currentUserId === 0) {
            return false;
        }

        $participantIds = [];
        if (!empty($thread->participants)) {
            $decoded = json_decode((string)$thread->participants, true);
            if (is_array($decoded)) {
                $participantIds = array_map('intval', $decoded);
            }
        }

        $canManage = $authorization !== null && $authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE);
        return (int)$thread->user_id === $currentUserId || in_array($currentUserId, $participantIds, true) || $canManage;
    }

    public function resolveReplyAvailability(
        Thread $thread,
        ?int $userId,
        ?PrincipalAuthorizationInterface $authorization,
        Translator $translator,
        ?object $solutionPost,
        string $threadUrl
    ): array {
        $isLocked = !empty($thread->is_locked);
        $isSolved = !empty($thread->is_solved) || $solutionPost !== null;
        $isGuest = ($userId === null || $userId <= 0);

        $canReply = false;
        $replyStatus = 'unauthorized';
        $unauthorizedReason = '';

        if ($isLocked) {
            $replyStatus = 'locked';
            $unauthorizedReason = $translator->trans('threads.locked_message');
        } elseif ($isGuest) {
            $guestAllowed = (new RbacEngine())->guestHasPermission(\App\Domain\Enums\SystemCapability::POST_CREATE);
            if ($guestAllowed) {
                $canReply = true;
                $replyStatus = 'guest_allowed';
            } else {
                $replyStatus = 'guest';
            }
        } else {
            $allowsReply = $authorization === null || $authorization->allows($userId, \App\Domain\Enums\SystemCapability::POST_CREATE);
            if ($allowsReply) {
                $canReply = true;
                $replyStatus = 'authorized';
            } else {
                $replyStatus = 'unauthorized';
                $unauthorizedReason = $translator->trans('threads.reply_not_authorized');
            }
        }

        $loginUrl = route('login') . '?return_to=' . urlencode($threadUrl . '#reply-editor');

        return [
            'status' => $replyStatus,
            'can_reply' => $canReply,
            'is_locked' => $isLocked,
            'is_solved' => $isSolved,
            'is_guest' => $isGuest,
            'login_url' => $loginUrl,
            'reason' => $unauthorizedReason,
        ];
    }

    public function resolvePostsPermissions(?int $userId, ?PrincipalAuthorizationInterface $authorization): array
    {
        $hasUser = $userId !== null && $userId > 0;
        $canManageThreads = $authorization !== null && $hasUser && ($authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE) || $authorization->allows($userId, \App\Domain\Enums\SystemCapability::POST_EDIT_ANY));
        $canDeleteAnyPost = $authorization !== null && $hasUser && ($authorization->allows($userId, \App\Domain\Enums\SystemCapability::POST_DELETE_ANY) || $authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE));
        $canEditOwnPost = $authorization !== null && $hasUser ? $authorization->allows($userId, \App\Domain\Enums\SystemCapability::POST_EDIT) : $hasUser;
        $canDeleteOwnPost = $authorization !== null && $hasUser ? $authorization->allows($userId, \App\Domain\Enums\SystemCapability::POST_DELETE) : $hasUser;

        return [
            'can_manage_threads' => $canManageThreads,
            'can_delete_any_post' => $canDeleteAnyPost,
            'can_edit_own_post' => $canEditOwnPost,
            'can_delete_own_post' => $canDeleteOwnPost,
        ];
    }

    public function resolvePostbitCustomization(
        TemplateEngine $view,
        ?UserThemePreferenceRepositoryInterface $userPreferences,
        ?int $userId,
        string $tenantId
    ): array {
        $themeName = $view->getThemeManager()->getActiveTheme();
        $customizer = Container::getInstance()->has(ThemeCustomizer::class) ? Container::getInstance()->get(ThemeCustomizer::class) : null;
        $customs = $customizer !== null ? $customizer->getCustomizations($themeName, $tenantId, 'postbit') : [];
        $defaultOrientation = (string)($customs['postbit']['orientation'] ?? 'vertical');
        $defaultOrientation = in_array($defaultOrientation, ['horizontal', 'vertical'], true) ? $defaultOrientation : 'vertical';
        $allowOverride = !isset($customs['postbit']['user_override_allowed']) || $customs['postbit']['user_override_allowed'] === '1' || $customs['postbit']['user_override_allowed'] === true;

        $postbitOrientation = $defaultOrientation;
        if ($allowOverride && $userPreferences !== null && $userId !== null && $userId > 0) {
            $userPrefs = $userPreferences->getPreferences($userId, $tenantId, $themeName);
            $rawOrientation = $userPrefs['postbit_orientation'] ?? $userPrefs['postbit_layout'] ?? null;
            if ($rawOrientation !== null && in_array($rawOrientation, ['horizontal', 'vertical'], true)) {
                $postbitOrientation = (string)$rawOrientation;
            }
        }

        return [$postbitOrientation, (array)($customs['postbit'] ?? []), $themeName];
    }
}
