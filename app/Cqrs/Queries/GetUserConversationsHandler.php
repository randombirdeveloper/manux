<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface;

class GetUserConversationsHandler implements QueryHandlerInterface
{
    private ConversationRepositoryInterface $conversations;

    public function __construct(?ConversationRepositoryInterface $conversations = null)
    {
        $this->conversations = $conversations ?? app(ConversationRepositoryInterface::class);
    }

    public function handle(object $query): array
    {
        if (!$query instanceof GetUserConversationsQuery) {
            throw new \InvalidArgumentException('Expected instance of ' . GetUserConversationsQuery::class);
        }

        return $this->conversations->findByUser($query->userId, $query->limit, $query->offset);
    }
}
