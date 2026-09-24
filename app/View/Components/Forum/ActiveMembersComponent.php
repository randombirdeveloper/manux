<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Domain\Repositories\UserRepositoryInterface;
use App\View\Components\AbstractComponent;

class ActiveMembersComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'active-members';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'users';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'limit' => 12,
            'badge' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'limit' => 'number',
            'badge' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $defaultTitle = (string)__('components.active_members.title');
        $rawTitle = trim((string)($p['title'] ?? ''));
        $title = ($rawTitle !== '' && $rawTitle !== $defaultTitle) ? $this->sanitize($rawTitle) : $defaultTitle;
        $limit = max(1, min(24, (int)($p['limit'] ?? 12)));

        $members = [];
        $userRepo = null;
        if (array_key_exists('members', $slots)) {
            $members = is_array($slots['members']) ? $slots['members'] : [];
        } else {
            if (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
                $userRepo = app(UserRepositoryInterface::class);
            }

            if ($userRepo instanceof UserRepositoryInterface) {
                $users = $userRepo->findBy(['is_active' => 1], ['id' => 'DESC'], $limit);
                foreach ($users as $u) {
                    $members[] = [
                        'id' => (int)($u->id ?? 0),
                        'username' => (string)($u->username ?? ''),
                        'avatar' => \App\Core\UploadPathConfig::getAvatarUrl((string)($u->avatar ?? '')),
                    ];
                }
            }
        }

        $widgetId = (string)($slots['widget_id'] ?? uniqid('am_', false));
        $bodyId = "active-members-body-{$widgetId}";
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $storageKey = "collapse_am_{$widgetId}";
        $memberCount = count($members);

        $totalMembers = 0;
        if ($userRepo instanceof UserRepositoryInterface) {
            $totalMembers = (int)$userRepo->count(['is_active' => 1]);
        }
        if ($totalMembers <= 0) {
            $totalMembers = $memberCount;
        }

        $badgeProp = trim((string)($p['badge'] ?? ''));
        if ($badgeProp !== '') {
            $badgeText = $this->sanitize($badgeProp);
        } elseif ($totalMembers > 0) {
            $badgeText = $totalMembers === 1
                ? (string)__('components.active_members.count_single', ['count' => (string)$totalMembers])
                : (string)__('components.active_members.count_multiple', ['count' => (string)$totalMembers]);
            if ($badgeText === 'components.active_members.count_single' || $badgeText === 'components.active_members.count_multiple') {
                $badgeText = (string)$totalMembers;
            }
        } else {
            $badgeText = '';
        }
        $badgeHtml = $badgeText !== '' ? "<span class='badge badge--secondary'>{$badgeText}</span>" : '';

        $html = "<div class='panel forum-card community-widget' data-widget-id='active-members'>
            <div class='panel__header'>
                <h3 class='panel__title'>
                    <span class='panel__title-icon'><i class='fa-solid fa-users'></i></span>
                    <span>{$title}</span>
                </h3>
                <div class='panel__actions'>
                    {$badgeHtml}
                    <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                        <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                    </button>
                </div>
            </div>
            <div id='{$bodyId}' class='panel__body'>";

        if (empty($members)) {
            $emptyText = $this->sanitize((string)__('components.active_members.empty'));
            $html .= "<p class='community-widget__text'>{$emptyText}</p>";
        } else {
            $html .= "<div class='community-members' data-community-members>";
            foreach ($members as $mem) {
                $mName = $this->sanitize($mem['username']);
                $mAvatar = \App\Core\UploadPathConfig::getAvatarUrl((string)($mem['avatar'] ?? ''));
                $mInitials = mb_strtoupper(mb_substr($mName !== '' ? $mName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
                $mUrl = route('user.profile', ['username' => $mName, 'id' => (string)$mem['id']]);

                $avatarEl = $mAvatar !== ''
                    ? "<img src='" . sanitize($mAvatar) . "' alt='{$mName}' class='community-member__avatar' />"
                    : "<div class='community-member__avatar community-member__avatar--fallback'>{$mInitials}</div>";

                $html .= "<a href='{$mUrl}' class='community-member' title='{$mName}'>{$avatarEl}</a>";
            }
            $html .= "</div>";

            if ($memberCount > 6) {
                $showAllText = $this->sanitize((string)__('components.active_members.show_all'));
                $showLessText = $this->sanitize((string)__('components.active_members.show_less'));
                $html .= "<button type='button' class='community-widget__expand-btn' data-members-toggle aria-expanded='false' data-text-more='{$showAllText}' data-text-less='{$showLessText}'><span>{$showAllText}</span> <i class='fa-solid fa-chevron-down'></i></button>";
            }
        }

        $html .= "</div></div>";
        return $html;
    }
}
