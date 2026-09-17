<?php

declare(strict_types=1);

namespace App\Notifications;

final class DigestNotification
{
    public function __construct(
        public readonly int $userId,
        public readonly string $frequency,
        public readonly array $notifications = [],
        public readonly array $threads = []
    ) {
    }

    public function toMail(): array
    {
        $subject = $this->frequency === 'weekly'
            ? __('notifications.digest.subject_weekly')
            : __('notifications.digest.subject_daily');

        $html = '<div style="font-family:sans-serif;line-height:1.6;color:#333;">';
        $html .= '<h2>' . sanitize($subject) . '</h2>';

        if (!empty($this->notifications)) {
            $html .= '<h3>' . sanitize(__('notifications.title')) . '</h3><ul>';
            foreach ($this->notifications as $item) {
                $type = sanitize((string)($item['type'] ?? 'Notification'));
                $html .= '<li>' . $type . '</li>';
            }
            $html .= '</ul>';
        }

        if (!empty($this->threads)) {
            $html .= '<h3>' . sanitize(__('feeds.title.site')) . '</h3><ul>';
            foreach ($this->threads as $thread) {
                $title = sanitize((string)($thread['title'] ?? ''));
                $html .= '<li>' . $title . '</li>';
            }
            $html .= '</ul>';
        }

        $html .= '</div>';
        $text = strip_tags($html);

        return [
            'subject' => $subject,
            'html' => $html,
            'text' => $text,
        ];
    }
}
