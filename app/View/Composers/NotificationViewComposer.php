<?php

declare(strict_types=1);

namespace App\View\Composers;

final class NotificationViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'notifications/index' => self::composeNotificationsIndex($data),
            default => $data,
        };
    }

    private static function composeNotificationsIndex(array $data): array
    {
        $rawNotifications = $data['notifications'] ?? [];
        $filterMode = (string)($data['filter'] ?? 'all');
        $unread = (int)($data['unreadCount'] ?? 0);
        $csrfToken = function_exists('csrf_token') ? csrf_token() : '';

        $formatted = [];
        foreach ($rawNotifications as $notification) {
            $nId = is_object($notification) ? (int)($notification->id ?? 0) : (int)($notification['id'] ?? 0);
            $isRead = is_object($notification) ? !empty($notification->is_read) : !empty($notification['is_read']);
            $type = is_object($notification) ? (string)($notification->type ?? '') : (string)($notification['type'] ?? '');
            $createdAt = is_object($notification) ? (string)($notification->created_at ?? '') : (string)($notification['created_at'] ?? '');

            $payloadRaw = is_object($notification) ? ($notification->data ?? null) : ($notification['data'] ?? null);
            $payload = is_array($payloadRaw) ? $payloadRaw : (json_decode((string)($payloadRaw ?? '{}'), true) ?: []);

            $actorName = (string)($payload['user'] ?? ($payload['username'] ?? ($payload['actor_name'] ?? ($payload['reactor_name'] ?? ''))));
            $threadTitle = (string)($payload['thread'] ?? ($payload['thread_title'] ?? ''));
            $badgeName = (string)($payload['badge'] ?? ($payload['badge_name'] ?? ''));
            $threadId = (int)($payload['thread_id'] ?? 0);
            $postId = (int)($payload['post_id'] ?? 0);

            $targetUrl = '';
            if ($threadId > 0 && function_exists('thread_url')) {
                $threadTarget = !empty($payload['thread_slug'])
                    ? ['id' => $threadId, 'slug' => (string)$payload['thread_slug'], 'title' => (string)($payload['thread_title'] ?? '')]
                    : $threadId;
                $targetUrl = thread_url($threadTarget, [], $postId > 0 ? 'post-' . $postId : null);
            } elseif (!empty($payload['url'])) {
                $targetUrl = (string)$payload['url'];
            }

            $typeKey = strtolower(basename(str_replace('\\', '/', $type)));
            $iconClass = 'fa-bell';
            $defaultAuthor = (string)__('components.forum.author');
            $defaultThreads = (string)__('messages.threads');
            $authorParam = $actorName !== '' ? $actorName : $defaultAuthor;
            $threadParam = $threadTitle !== '' ? $threadTitle : $defaultThreads;

            if (in_array($typeKey, ['new_reply', 'thread_reply', 'reply', 'post_created'], true)) {
                $iconClass = 'fa-reply';
                $message = (string)__('notifications.new_reply', ['user' => $authorParam, 'thread' => $threadParam]);
            } elseif (in_array($typeKey, ['new_mention', 'mention'], true)) {
                $iconClass = 'fa-at';
                $message = (string)__('notifications.new_mention', ['user' => $authorParam, 'thread' => $threadParam]);
            } elseif (in_array($typeKey, ['post_reaction', 'reaction', 'thread_reaction'], true)) {
                $iconClass = 'fa-heart';
                $message = (string)__('notifications.post_reaction', ['user' => $authorParam, 'thread' => $threadParam]);
            } elseif ($typeKey === 'badge_earned') {
                $iconClass = 'fa-award';
                $message = (string)__('notifications.badge_earned', ['badge' => $badgeName !== '' ? $badgeName : 'Badge']);
            } elseif (in_array($typeKey, ['new_message', 'private_message'], true)) {
                $iconClass = 'fa-envelope';
                $message = (string)__('notifications.new_message', ['user' => $authorParam]);
            } elseif ($typeKey === 'thread_locked') {
                $iconClass = 'fa-lock';
                $message = (string)__('notifications.thread_locked', ['thread' => $threadParam]);
            } elseif ($typeKey === 'subscription_update') {
                $iconClass = 'fa-rss';
                $message = (string)__('notifications.subscription_update', ['thread' => $threadParam]);
            } elseif ($typeKey === 'report_resolved') {
                $iconClass = 'fa-check';
                $message = (string)__('notifications.report_resolved', ['item' => $threadParam]);
            } elseif (in_array($typeKey, ['system_update', 'system'], true)) {
                $iconClass = 'fa-database';
                $locale = function_exists('current_locale') ? current_locale() : 'en';
                $message = ($locale === 'tr' && !empty($payload['message'])) ? (string)$payload['message'] : (string)__('notifications.system');
            } else {
                $message = !empty($payload['message']) ? localized_value($payload['message']) : (string)__('notifications.system');
            }

            $markReadUrl = ($nId > 0 && function_exists('route')) ? route('notifications.mark_read', ['id' => $nId]) : '';

            $formatted[] = [
                'id' => $nId,
                'isRead' => $isRead,
                'type' => $type,
                'createdAt' => $createdAt,
                'iconClass' => $iconClass,
                'message' => $message,
                'targetUrl' => $targetUrl,
                'markReadUrl' => $markReadUrl,
            ];
        }

        $data['notifications'] = $formatted;
        $data['filterMode'] = $filterMode;
        $data['unread'] = $unread;
        $data['csrfToken'] = $csrfToken;
        $data['markAllReadUrl'] = function_exists('route') ? route('notifications.mark_all_read') : '';
        $data['filterAllUrl'] = function_exists('route') ? (route('notifications.index') . '?filter=all') : '';
        $data['filterUnreadUrl'] = function_exists('route') ? (route('notifications.index') . '?filter=unread') : '';

        return $data;
    }
}
