<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ConversationMessage;
use App\Domain\Repositories\ConversationMessageRepositoryInterface as LegacyConversationMessageRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;

class DatabaseConversationMessageRepository implements ConversationMessageRepositoryInterface, LegacyConversationMessageRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function find(int $id): ?ConversationMessage
    {
        $res = $this->entityStore->find(ConversationMessage::class, $id);
        return $res instanceof ConversationMessage ? $res : null;
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->entityStore->findBy(ConversationMessage::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findByConversation(int $conversationId, int $limit = 50, int $offset = 0): array
    {
        return $this->entityStore->findBy(
            ConversationMessage::class,
            ['conversation_id' => $conversationId],
            ['id' => 'ASC'],
            $limit,
            $offset
        );
    }

    public function save(ConversationMessage $message): void
    {
        if ($message->created_at === '') {
            $message->created_at = date('Y-m-d H:i:s');
        }
        $this->entityStore->save($message);
    }

    public function markAsRead(int $conversationId, int $userId): void
    {
        $this->entityStore->updateWhere(
            ConversationMessage::class,
            [
                'is_read' => 1,
                'read_at' => date('Y-m-d H:i:s'),
            ],
            [
                'conversation_id' => $conversationId,
                'sender_id' => ['!=', $userId],
                'is_read' => 0,
            ]
        );
    }
}
