<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Forum;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\RbacEngine;
use App\Core\Container;
use App\Domain\Entities\Thread;
use App\I18n\Translator;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\View\TemplateEngine;
use App\View\ThemeCustomizer;

final class ThreadDetailAccessHelper
{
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
