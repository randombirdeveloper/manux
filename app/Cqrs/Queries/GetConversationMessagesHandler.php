<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Application\Contracts\EntityStoreInterface;
use App\Cqrs\QueryHandlerInterface;
use App\Domain\Entities\ConversationMessage;

class GetConversationMessagesHandler implements QueryHandlerInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function handle(object $query): array
    {
        assert($query instanceof GetConversationMessagesQuery);

        return $this->em->findBy(
            ConversationMessage::class,
            ['conversation_id' => $query->conversationId],
            ['created_at' => 'ASC'],
            $query->limit,
            $query->offset
        );
    }
}
