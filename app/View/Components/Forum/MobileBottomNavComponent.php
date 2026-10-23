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

        return $this->renderView('theme.default.block.forum.mobile_bottom_nav', [
            'active_tab' => $activeTab,
            'home_url' => route('forum.index'),
            'categories_url' => route('categories.index'),
            'notifications_url' => route('notifications.index'),
            'new_thread_url' => route('threads.create'),
            'profile_url' => route('user.profile', ['username' => 'me', 'id' => '1']),
            'nav_aria_label' => (string)__('messages.nav_home'),
            'home_text' => (string)__('messages.nav_home'),
            'categories_text' => (string)__('messages.nav_categories'),
            'notifications_text' => (string)__('messages.nav_notifications'),
            'profile_text' => (string)__('messages.nav_profile'),
            'create_topic_text' => (string)__('messages.create_topic'),
            'notif_badge' => $unreadNotifs > 0 ? ($unreadNotifs > 99 ? '99+' : (string)$unreadNotifs) : '',
            'dm_badge' => $unreadDms > 0 ? ($unreadDms > 99 ? '99+' : (string)$unreadDms) : '',
        ]);
    }
}
