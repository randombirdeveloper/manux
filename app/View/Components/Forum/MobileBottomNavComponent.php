<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class MobileBottomNavComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'mobile-bottom-nav';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'mobile-screen';
    }

    public function getDefaultProps(): array
    {
        return [
            'active_tab' => 'home',
            'unread_notifications_count' => 0,
            'unread_messages_count' => 0,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'active_tab' => 'text',
            'unread_notifications_count' => 'integer',
            'unread_messages_count' => 'integer',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $activeTab = (string)($p['active_tab'] ?? 'home');
        $unreadNotifs = (int)($p['unread_notifications_count'] ?? ($slots['unread_notifications_count'] ?? 0));
        $unreadDms = (int)($p['unread_messages_count'] ?? ($slots['unread_messages_count'] ?? 0));

        $homeUrl = route('forum.index');
        $categoriesUrl = route('categories.index');
        $notificationsUrl = route('notifications.index');
        $newThreadUrl = route('threads.create');
        $profileUrl = route('user.profile', ['username' => 'me', 'id' => '1']);

        $homeText = htmlspecialchars(__('messages.nav_home'), ENT_QUOTES, 'UTF-8');
        $categoriesText = htmlspecialchars(__('messages.nav_categories'), ENT_QUOTES, 'UTF-8');
        $notificationsText = htmlspecialchars(__('messages.nav_notifications'), ENT_QUOTES, 'UTF-8');
        $messagesText = htmlspecialchars(__('messages.nav_messages'), ENT_QUOTES, 'UTF-8');
        $profileText = htmlspecialchars(__('messages.nav_profile'), ENT_QUOTES, 'UTF-8');
        $createTopicText = htmlspecialchars(__('messages.create_topic'), ENT_QUOTES, 'UTF-8');

        $notifBadgeHtml = $unreadNotifs > 0
            ? '<span class="mobile-nav-badge">' . ($unreadNotifs > 99 ? '99+' : $unreadNotifs) . '</span>'
            : '';

        $dmBadgeHtml = $unreadDms > 0
            ? '<span class="mobile-nav-badge">' . ($unreadDms > 99 ? '99+' : $unreadDms) . '</span>'
            : '';

        return <<<HTML
<nav class="mobile-bottom-bar" aria-label="Mobile Bottom Navigation">
    <div class="mobile-bottom-bar__inner">
        <a href="{$homeUrl}" class="mobile-nav-item {$this->activeClass($activeTab, 'home')}" aria-label="{$homeText}">
            <i class="fa-solid fa-house" aria-hidden="true"></i>
            <span class="mobile-nav-label">{$homeText}</span>
        </a>

        <a href="{$categoriesUrl}" class="mobile-nav-item {$this->activeClass($activeTab, 'categories')}" aria-label="{$categoriesText}">
            <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
            <span class="mobile-nav-label">{$categoriesText}</span>
        </a>

        <a href="{$newThreadUrl}" class="mobile-nav-item mobile-nav-item--action" aria-label="{$createTopicText}">
            <div class="mobile-nav-fab">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
            </div>
        </a>

        <a href="{$notificationsUrl}" class="mobile-nav-item {$this->activeClass($activeTab, 'notifications')}" aria-label="{$notificationsText}">
            <div class="mobile-nav-icon-wrap">
                <i class="fa-solid fa-bell" aria-hidden="true"></i>
                {$notifBadgeHtml}
            </div>
            <span class="mobile-nav-label">{$notificationsText}</span>
        </a>

        <a href="{$profileUrl}" class="mobile-nav-item {$this->activeClass($activeTab, 'profile')}" aria-label="{$profileText}">
            <div class="mobile-nav-icon-wrap">
                <i class="fa-solid fa-user" aria-hidden="true"></i>
                {$dmBadgeHtml}
            </div>
            <span class="mobile-nav-label">{$profileText}</span>
        </a>
    </div>
</nav>
HTML;
    }

    private function activeClass(string $current, string $target): string
    {
        return $current === $target ? 'mobile-nav-item--active' : '';
    }
}
