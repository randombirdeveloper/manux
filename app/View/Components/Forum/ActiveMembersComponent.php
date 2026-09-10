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
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'limit' => 'number',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $defaultTitle = (string)__('components.active_members.title');
        $rawTitle = trim((string)($p['title'] ?? ''));
        $title = ($rawTitle !== '' && $rawTitle !== 'Aktif Üyeler') ? $this->sanitize($rawTitle) : $defaultTitle;
        $limit = max(1, min(24, (int)($p['limit'] ?? 12)));

        $members = [];
        $userRepo = null;
        if (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
            $userRepo = app(UserRepositoryInterface::class);
        }

        if ($userRepo instanceof UserRepositoryInterface) {
            $users = $userRepo->findBy(['is_active' => 1], ['id' => 'DESC'], $limit);
            foreach ($users as $u) {
                $members[] = [
                    'id' => (int)($u->id ?? 0),
                    'username' => (string)($u->username ?? ''),
                    'avatar' => (string)($u->avatar ?? ''),
                ];
            }
        }

        $memberCount = count($members);
        $html = "<div class='panel community-widget' data-widget-id='active-members'>
            <div class='panel__header'>
                <h3 class='panel__title'>
                    <span class='panel__title-icon'><i class='fa-solid fa-users'></i></span>
                    <span>{$title}</span>
                </h3>
            </div>
            <div class='panel__body'>";

        if (empty($members)) {
            $emptyText = $this->sanitize((string)__('components.active_members.empty'));
            $html .= "<p class='community-widget__text'>{$emptyText}</p>";
        } else {
            $html .= "<div class='community-members' data-community-members>";
            foreach ($members as $mem) {
                $mName = $this->sanitize($mem['username']);
                $mAvatar = $mem['avatar'];
                $mInitials = mb_strtoupper(mb_substr($mName !== '' ? $mName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
                $mUrl = function_exists('route') ? route('user.profile', ['username' => $mName, 'id' => (string)$mem['id']]) : '/user/' . $mem['id'];

                $avatarEl = $mAvatar !== ''
                    ? "<img src='" . htmlspecialchars($mAvatar) . "' alt='{$mName}' class='community-member__avatar' />"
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
