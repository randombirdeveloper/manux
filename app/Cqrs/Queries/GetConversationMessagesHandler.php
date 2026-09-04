<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;

class GetConversationMessagesHandler implements QueryHandlerInterface
{
    private ConversationMessageRepositoryInterface $messages;

    public function __construct(?ConversationMessageRepositoryInterface $messages = null)
    {
        $this->messages = $messages ?? app(ConversationMessageRepositoryInterface::class);
    }

    public function handle(object $query): array
    {
        assert($query instanceof GetConversationMessagesQuery);

        return $this->messages->findByConversation(
            $query->conversationId,
            $query->limit,
            $query->offset
        );
    }
}
