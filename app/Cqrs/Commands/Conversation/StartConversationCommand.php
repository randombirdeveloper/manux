<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Conversation;

use App\Shared\Application\Bus\CommandInterface;

class StartConversationCommand implements CommandInterface
{
    public function __construct(
        public int $creatorId,
        public int $recipientId,
        public string $title,
        public string $initialMessage,
        public bool $requireRecipient = true
    ) {
    }
}
