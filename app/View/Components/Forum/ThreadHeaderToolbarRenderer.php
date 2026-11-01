<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Core\FileLoader;

final class ThreadHeaderToolbarRenderer
{
    public function renderToolbar(
        int $threadId,
        string $threadTitle,
        string $threadUrl,
        string $loginUrl,
        bool $isLocked,
        bool $canReply,
        bool $isGuest,
        int $currentUserId,
        bool $isSubscribed,
        bool $hasSearch,
        bool $hasActions,
        array $slots,
        mixed $thread
    ): string {
        if (!$hasSearch && !$hasActions) {
            return '';
        }

        $orientation = (string)($slots['postbitOrientation'] ?? 'vertical');
        $orientation = in_array($orientation, ['horizontal', 'vertical'], true) ? $orientation : 'vertical';
        $config = (array)($slots['postbitConfig'] ?? []);
        $allowOverride = !isset($config['user_override_allowed']) || in_array($config['user_override_allowed'], [true, 1, '1'], true);
        $showLayoutSwitch = $allowOverride && !empty($slots['isThreadDetail']);

        $layoutModes = [];
        if ($showLayoutSwitch) {
            foreach (['horizontal' => 'bars', 'vertical' => 'table-columns'] as $mode => $icon) {
                $layoutModes[] = [
                    'key' => $mode,
                    'icon' => $icon,
                    'name' => (string)($mode === 'horizontal' ? __('theme.orientation_horizontal') : __('theme.orientation_vertical')),
                    'description' => (string)($mode === 'horizontal' ? __('theme.postbit_side_by_side') : __('theme.postbit_stacked')),
                    'pressed' => $orientation === $mode ? 'true' : 'false',
                ];
            }
        }

        $sharePluginHtml = '';
        if ($hasActions) {
            $container = \App\Core\Container::getInstance();
            $hasRuntime = $container !== null && (
                $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
                || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
                || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
            );
            $themeHooks = \App\View\Theme\ThemeHookEngine::getInstance();
            if ($themeHooks->hasHook('thread_share_dropdown')) {
                $sharePluginHtml = $themeHooks->renderHook('thread_share_dropdown', [$threadUrl, $threadTitle]);
            } elseif (!$hasRuntime && $container->has(\App\Plugins\SocialSharePlugin\Services\SocialShareService::class)) {
                $sharePluginHtml = $container->get(\App\Plugins\SocialSharePlugin\Services\SocialShareService::class)->renderDropdown($threadUrl, $threadTitle);
            } elseif (!$hasRuntime && class_exists(\App\Plugins\SocialSharePlugin\Services\SocialShareService::class)) {
                $sharePluginHtml = (new \App\Plugins\SocialSharePlugin\Services\SocialShareService())->renderDropdown($threadUrl, $threadTitle);
            }
        }

        $followText = (string)__('theme.thread_view.follow');
        $unfollowText = (string)__('theme.thread_view.unfollow');
        $bookmarkText = (string)__('bookmarks.title');
        $isBookmarked = false;
        if ($currentUserId > 0 && $threadId > 0 && function_exists('app')) {
            try {
                if (app()->has(\App\Domain\Repositories\BookmarkRepositoryInterface::class)) {
                    $bRepo = app(\App\Domain\Repositories\BookmarkRepositoryInterface::class);
                    $isBookmarked = $bRepo->findOneBy(['user_id' => $currentUserId, 'thread_id' => $threadId]) !== null;
                }
            } catch (\Throwable) {
                $isBookmarked = false;
            }
        }

        return trim(FileLoader::capture('theme.default.block.forum.thread_header_toolbar', [
            'thread_id' => $threadId,
            'thread_url' => $threadUrl,
            'login_url' => $loginUrl,
            'is_locked' => $isLocked,
            'can_reply' => $canReply,
            'is_guest' => $isGuest,
            'current_user_id' => $currentUserId,
            'is_subscribed' => $isSubscribed,
            'subscribed_attr' => $isSubscribed ? 'true' : 'false',
            'is_bookmarked' => $isBookmarked,
            'bookmark_text' => $bookmarkText,
            'bookmark_icon' => $isBookmarked ? 'fa-solid fa-star text-primary' : 'fa-regular fa-star',
            'has_search' => $hasSearch,
            'search_action' => route('search.results'),
            'search_placeholder' => (string)__('threads.search_in_this_thread'),
            'search_btn_text' => (string)__('search_engine.search_button'),
            'show_layout_switch' => $showLayoutSwitch,
            'layout_label' => (string)__('theme.postbit_layout_label'),
            'layout_modes' => $layoutModes,
            'has_actions' => $hasActions,
            'share_text' => (string)__('theme.thread.share'),
            'reply_text' => (string)__('messages.leave_reply'),
            'follow_text' => $followText,
            'unfollow_text' => $unfollowText,
            'follow_label' => $isSubscribed ? $unfollowText : $followText,
            'follow_icon' => $isSubscribed ? 'fa-solid fa-bookmark text-primary' : 'fa-regular fa-bookmark',
            'share_plugin_html' => $sharePluginHtml,
            'slot_actions_html' => $hasActions
                ? render_slot('thread.detail.header_actions', ['thread' => $thread, 'thread_id' => $threadId, 'current_user_id' => $currentUserId])
                : '',
        ]));
    }
}
