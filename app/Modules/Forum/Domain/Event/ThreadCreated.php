<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Event;

use App\Domain\Events\DomainEventInterface;
use DateTimeImmutable;

class ThreadCreated implements DomainEventInterface
{
    public int $thread_id = 0;
    public int $user_id = 0;
    public int $category_id = 0;
    public string $title = '';
    public string $slug = '';
    private DateTimeImmutable $occurredAt;
    private bool $stopped = false;

    public function __construct(
        int $threadId = 0,
        int $userId = 0,
        int $categoryId = 0,
        string $title = '',
        string $slug = '',
        ?DateTimeImmutable $occurredAt = null
    ) {
        $this->thread_id = $threadId;
        $this->user_id = $userId;
        $this->category_id = $categoryId;
        $this->title = $title;
        $this->slug = $slug;
        $this->occurredAt = $occurredAt ?? new DateTimeImmutable();
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function getEventName(): string
    {
        return 'thread.created';
    }

    public function getOccurredOn(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function isPropagationStopped(): bool
    {
        return $this->stopped;
    }
}
