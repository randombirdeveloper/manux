<?php

declare(strict_types=1);

namespace Manux\Extension\MercureRealtime;

final class MercureTopicRegistry
{
    public function __construct(private readonly string $baseUrl)
    {
    }

    public function thread(int $threadId, string $event): string
    {
        $safeEvent = preg_replace('/[^a-z0-9_-]/', '', strtolower($event)) ?: 'events';
        return rtrim($this->baseUrl, '/') . '/realtime/threads/' . $threadId . '/' . $safeEvent;
    }

    public function threadReplies(int $threadId): string
    {
        return $this->thread($threadId, 'replies');
    }

    public function user(int $userId): string
    {
        return rtrim($this->baseUrl, '/') . '/realtime/users/' . $userId . '/notifications';
    }

    public function buildReplyToastDataset(int $threadId, string $title, string $text, string $confirmLabel): array
    {
        return [
            'data-mercure-topic' => $this->threadReplies($threadId),
            'data-swal-title' => $title,
            'data-swal-text' => $text,
            'data-swal-confirm' => $confirmLabel,
            'data-swal-icon' => 'info',
        ];
    }
}

