<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Conversation;

class SendMessageCommand
{
    public function __construct(
        public int $conversationId,
        public int $senderId,
        public string $message
    ) {}
}
