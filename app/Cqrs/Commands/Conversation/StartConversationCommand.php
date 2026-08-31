<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Conversation;

class StartConversationCommand
{
    public function __construct(
        public int $creatorId,
        public int $recipientId,
        public string $title,
        public string $initialMessage
    ) {}
}
