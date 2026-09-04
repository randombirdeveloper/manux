<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Conversation;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface as CanonicalConversationRepositoryInterface;

interface ConversationRepositoryInterface extends CanonicalConversationRepositoryInterface, RepositoryInterface
{
    public function findByParticipants(int $userOneId, int $userTwoId): ?Conversation;
}
