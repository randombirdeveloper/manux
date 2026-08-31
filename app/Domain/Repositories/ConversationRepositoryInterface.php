<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Conversation;

interface ConversationRepositoryInterface extends RepositoryInterface
{
    public function findByUser(int $userId, int $limit = 20, int $offset = 0): array;

    public function findByParticipants(int $userOneId, int $userTwoId): ?Conversation;
}
