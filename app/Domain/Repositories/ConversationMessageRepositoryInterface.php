<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\ConversationMessage;

interface ConversationMessageRepositoryInterface
{
    public function findByConversation(int $conversationId, int $limit = 50, int $offset = 0): array;

    public function save(ConversationMessage $message): void;

    public function markAsRead(int $conversationId, int $userId): void;
}
