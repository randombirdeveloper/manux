<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Conversation;

use App\Shared\Application\Bus\CommandInterface;

class SendMessageCommand implements CommandInterface
{
    public function __construct(
        public int $conversationId,
        public int $senderId,
        public string $message
    ) {
    }
}
