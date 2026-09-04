<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Domain\Repository;

use App\Domain\Entities\ConversationMessage;

interface ConversationMessageRepositoryInterface
{
    public function find(int $id): ?ConversationMessage;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    public function findByConversation(int $conversationId, int $limit = 50, int $offset = 0): array;

    public function save(ConversationMessage $message): void;

    public function markAsRead(int $conversationId, int $userId): void;
}
