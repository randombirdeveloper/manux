<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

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

        $html = "<div class='thread-toolbar'>";

        if ($hasSearch) {
            $searchAction = route('search.results');
            $searchPlaceholder = sanitize((string)__('threads.search_in_this_thread'));
            $searchBtnText = sanitize((string)__('search_engine.search_button'));
            $html .= "<form action='{$searchAction}' method='GET' class='thread-toolbar__search' role='search'>
                <i class='fa-solid fa-magnifying-glass' aria-hidden='true'></i>
                <input type='search' name='q' class='thread-toolbar__search-input' aria-label='{$searchPlaceholder}' placeholder='{$searchPlaceholder}' autocomplete='off' required />
                <input type='hidden' name='scope' value='thread' />
                <input type='hidden' name='thread_id' value='{$threadId}' />
                <button type='submit' class='btn thread-toolbar__search-button'>
                    {$searchBtnText}
                </button>
            </form>";
        }

        $html .= $this->renderLayoutSwitch($slots);

        if ($hasActions) {
            $html .= $this->renderActionButtons(
                $threadId,
                $threadTitle,
                $threadUrl,
                $loginUrl,
                $isLocked,
                $canReply,
                $isGuest,
                $currentUserId,
                $isSubscribed,
                $slots,
                $thread
            );
        }

        $html .= "</div>";
        return $html;
    }

    private function renderLayoutSwitch(array $slots): string
    {
        $orientation = (string)($slots['postbitOrientation'] ?? 'vertical');
        $orientation = in_array($orientation, ['horizontal', 'vertical'], true) ? $orientation : 'vertical';
        $config = (array)($slots['postbitConfig'] ?? []);
        $allowOverride = !isset($config['user_override_allowed']) || in_array($config['user_override_allowed'], [true, 1, '1'], true);

        if (!$allowOverride || empty($slots['isThreadDetail'])) {
            return '';
        }

        $layoutLabel = sanitize((string)__('theme.postbit_layout_label'));
        $html = "<div class='postbit-layout-switch thread-toolbar__layout-switch' role='group' aria-label='{$layoutLabel}'>";
        foreach (['horizontal' => 'bars', 'vertical' => 'table-columns'] as $mode => $icon) {
            $name = sanitize((string)($mode === 'horizontal' ? __('theme.orientation_horizontal') : __('theme.orientation_vertical')));
            $description = sanitize((string)($mode === 'horizontal' ? __('theme.postbit_side_by_side') : __('theme.postbit_stacked')));
            $pressed = $orientation === $mode ? 'true' : 'false';
            $html .= "<button type='button' class='postbit-layout-switch__button thread-toolbar__layout-btn' data-postbit-mode='{$mode}' aria-controls='thread-posts-flow' aria-pressed='{$pressed}' title='{$description}'>
                <i class='fa-solid fa-{$icon}' aria-hidden='true'></i>
                <span>{$name}</span>
            </button>";
        }
        $html .= "</div>";
        return $html;
    }

    private function renderActionButtons(
        int $threadId,
        string $threadTitle,
        string $threadUrl,
        string $loginUrl,
        bool $isLocked,
        bool $canReply,
        bool $isGuest,
        int $currentUserId,
        bool $isSubscribed,
        array $slots,
        mixed $thread
    ): string {
        $shareText = sanitize((string)__('theme.thread.share'));
        $replyText = sanitize((string)__('messages.leave_reply'));
        $followText = sanitize((string)__('theme.thread_view.follow'));
        $unfollowText = sanitize((string)__('theme.thread_view.unfollow'));
        $followLabel = $isSubscribed ? $unfollowText : $followText;
        $followIcon = $isSubscribed ? 'fa-solid fa-bookmark text-primary' : 'fa-regular fa-bookmark';
        $subscribedAttr = $isSubscribed ? 'true' : 'false';
        $activeClass = $isSubscribed ? ' is-active' : '';

        $html = "<div class='thread-header-actions'>";

        if ($currentUserId > 0) {
            $html .= "<button type='button' class='btn btn--outline thread-toolbar__action{$activeClass}' data-action='follow-thread' data-thread-id='{$threadId}' data-subscribed='{$subscribedAttr}' data-follow-label='{$followText}' data-unfollow-label='{$unfollowText}' title='{$followLabel}' aria-label='{$followLabel}' aria-pressed='{$subscribedAttr}'>
                <i class='{$followIcon} text-xs' aria-hidden='true'></i><span>{$followLabel}</span>
            </button>";
        }

        $sharePluginHtml = '';
        $container = \App\Core\Container::getInstance();
        $hasRuntime = $container !== null && (
            $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
            || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
            || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
        );
        $isShareActive = $hasRuntime ? extension_active('social_share') : \App\Plugins\SocialSharePlugin\SocialSharePlugin::isAttached();
        if ($isShareActive) {
            $shareService = function_exists('app') && app()->has(\App\Plugins\SocialSharePlugin\Services\SocialShareService::class)
                ? app(\App\Plugins\SocialSharePlugin\Services\SocialShareService::class)
                : new \App\Plugins\SocialSharePlugin\Services\SocialShareService();
            $sharePluginHtml = $shareService->renderDropdown($threadUrl, $threadTitle);
        }

        if ($sharePluginHtml !== '') {
            $html .= "<div class='thread-share-wrap' style='position: relative; display: inline-block;'>
                <button type='button' class='btn btn--outline thread-toolbar__action' data-action='toggle-share-menu' data-url='" . sanitize($threadUrl) . "' title='{$shareText}' aria-label='{$shareText}' aria-expanded='false' aria-haspopup='true'>
                    <i class='fa-solid fa-share-nodes text-xs' aria-hidden='true'></i><span>{$shareText}</span>
                </button>
                {$sharePluginHtml}
            </div>";
        } else {
            $html .= "<button type='button' class='btn btn--outline thread-toolbar__action' data-action='share' data-url='" . sanitize($threadUrl) . "' title='{$shareText}' aria-label='{$shareText}'>
                <i class='fa-solid fa-share-nodes text-xs' aria-hidden='true'></i><span>{$shareText}</span>
            </button>";
        }

        if (!$isLocked) {
            if ($canReply) {
                $html .= "<a href='#reply-editor' class='btn btn--primary thread-toolbar__action'>
                    <i class='fa-solid fa-reply text-xs' aria-hidden='true'></i><span>{$replyText}</span>
                </a>";
            } elseif ($isGuest) {
                $html .= "<a href='" . sanitize($loginUrl) . "' class='btn btn--primary thread-toolbar__action'>
                    <i class='fa-solid fa-reply text-xs' aria-hidden='true'></i><span>{$replyText}</span>
                </a>";
            }
        }
        $html .= render_slot('thread.detail.header_actions', ['thread' => $thread, 'thread_id' => $threadId, 'current_user_id' => $currentUserId]);
        $html .= "</div>";

        return $html;
    }
}
