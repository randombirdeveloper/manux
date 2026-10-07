<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Shared\Application\Bus\QueryInterface;

class GetConversationMessagesQuery implements QueryInterface
{
    public function __construct(
        public int $conversationId,
        public int $limit = 50,
        public int $offset = 0
    ) {
    }
}
