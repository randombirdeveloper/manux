<?php

declare(strict_types=1);

namespace App\Plugins\PollPlugin\Components;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Poll;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\View\Components\AbstractComponent;

final class ThreadPollHeaderActionComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'thread-poll-header-action';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'square-poll-vertical';
    }

    public function getDefaultProps(): array
    {
        return [
            'thread' => null,
            'thread_id' => 0,
            'current_user_id' => 0,
        ];
    }

    public function getEditableProps(): array
    {
        return [];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $thread = $props['thread'] ?? ($slots['thread'] ?? null);
        if ($thread === null) {
            return '';
        }

        $threadId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
        $threadUserId = is_object($thread) ? (int)($thread->user_id ?? 0) : (int)($thread['user_id'] ?? 0);
        $userId = (int)($props['current_user_id'] ?? (current_user_id() ?? 0));

        if ($userId <= 0 || $threadId <= 0) {
            return '';
        }

        $isOwner = ($userId === $threadUserId);
        $isAdminOrMod = false;

        if (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class)) {
            $auth = app(PrincipalAuthorizationInterface::class);
            $isAdminOrMod = $auth->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE) || $auth->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_EDIT_ANY);
        }

        if (!$isOwner && !$isAdminOrMod) {
            return '';
        }

        $pollRepo = function_exists('app') && app()->has(PollRepositoryInterface::class)
            ? app(PollRepositoryInterface::class)
            : null;

        $poll = $pollRepo instanceof PollRepositoryInterface ? $pollRepo->findByThreadId($threadId) : null;

        if (!$poll instanceof Poll) {
            $addLabel = sanitize((string)__('polls.add_poll'));
            return "
            <button type='button' class='btn btn--outline thread-toolbar__action' data-poll-trigger='create' data-thread-id='{$threadId}' title='{$addLabel}' aria-label='{$addLabel}'>
                <i class='fa-solid fa-chart-simple text-xs' aria-hidden='true'></i><span>{$addLabel}</span>
            </button>";
        }

        $pollId = (int)$poll->id;
        $isClosed = (bool)$poll->is_closed;
        $isExpired = !empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time();

        $editLabel = sanitize((string)__('polls.edit_poll'));
        $closeLabel = sanitize((string)__('polls.close_poll'));
        $reopenLabel = sanitize((string)__('polls.reopen_poll'));
        $deleteLabel = sanitize((string)__('polls.delete_poll'));
        $confirmCloseTitle = sanitize((string)__('polls.confirm_close_title'));
        $confirmCloseDesc = sanitize((string)__('polls.confirm_close_desc'));
        $confirmDeleteTitle = sanitize((string)__('polls.confirm_delete_title'));
        $confirmDeleteDesc = sanitize((string)__('polls.confirm_delete_desc'));
        $yesConfirm = sanitize((string)__('polls.yes_confirm'));
        $yesDelete = sanitize((string)__('polls.yes_delete'));
        $cancelText = sanitize((string)__('polls.cancel'));

        $optRepo = function_exists('app') && app()->has(PollOptionRepositoryInterface::class)
            ? app(PollOptionRepositoryInterface::class)
            : null;

        $hasVotes = false;
        if ($optRepo instanceof PollOptionRepositoryInterface) {
            $options = $optRepo->findByPollId($pollId);
            foreach ($options as $opt) {
                if ($opt instanceof \App\Domain\Entities\PollOption && (int)$opt->votes_count > 0) {
                    $hasVotes = true;
                    break;
                }
            }
        }

        $html = "<div class='flex items-center gap-1.5' data-poll-header-actions>";
        $html .= "<button type='button' class='btn btn--outline thread-toolbar__action' data-poll-trigger='edit' data-thread-id='{$threadId}' data-poll-id='{$pollId}' title='{$editLabel}' aria-label='{$editLabel}'>
            <i class='fa-solid fa-pen-to-square text-xs' aria-hidden='true'></i><span>{$editLabel}</span>
        </button>";

        if (!$isClosed && !$isExpired) {
            $html .= "<button type='button' class='btn btn--outline thread-toolbar__action' data-poll-trigger='close' data-thread-id='{$threadId}' data-poll-id='{$pollId}' data-swal-title='{$confirmCloseTitle}' data-swal-text='{$confirmCloseDesc}' data-swal-confirm-btn='{$yesConfirm}' data-swal-cancel-btn='{$cancelText}' title='{$closeLabel}' aria-label='{$closeLabel}'>
                <i class='fa-solid fa-lock text-xs' aria-hidden='true'></i><span>{$closeLabel}</span>
            </button>";
        } else {
            $html .= "<button type='button' class='btn btn--outline thread-toolbar__action' data-poll-trigger='reopen' data-thread-id='{$threadId}' data-poll-id='{$pollId}' title='{$reopenLabel}' aria-label='{$reopenLabel}'>
                <i class='fa-solid fa-lock-open text-xs' aria-hidden='true'></i><span>{$reopenLabel}</span>
            </button>";
        }

        if (!$hasVotes || $isAdminOrMod) {
            $html .= "<button type='button' class='btn btn--outline thread-toolbar__action text-rose-400 hover:text-rose-500' data-poll-trigger='delete' data-thread-id='{$threadId}' data-poll-id='{$pollId}' data-swal-title='{$confirmDeleteTitle}' data-swal-text='{$confirmDeleteDesc}' data-swal-confirm-btn='{$yesDelete}' data-swal-cancel-btn='{$cancelText}' title='{$deleteLabel}' aria-label='{$deleteLabel}'>
                <i class='fa-solid fa-trash-can text-xs' aria-hidden='true'></i><span>{$deleteLabel}</span>
            </button>";
        }

        $html .= "</div>";

        return $html;
    }
}
