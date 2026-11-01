<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Domain\Repository;

use App\Domain\Entities\Conversation;
use App\Domain\Repositories\RepositoryInterface;

interface ConversationRepositoryInterface extends RepositoryInterface
{
    public function find(int $id): ?object;

    public function findAll(): array;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    public function findByUser(int $userId, int $limit = 20, int $offset = 0): array;

    public function findByParticipants(int $userOneId, int $userTwoId): ?Conversation;

    public function save(object $conversation): void;

    public function delete(object $conversation): void;
}
