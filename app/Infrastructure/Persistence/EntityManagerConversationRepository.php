<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Conversation;
use App\Domain\Repositories\ConversationRepositoryInterface as LegacyConversationRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface;

class EntityManagerConversationRepository implements ConversationRepositoryInterface, LegacyConversationRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

    public function find(int $id): ?Conversation
    {
        $result = $this->em->find(Conversation::class, $id);
        return ($result instanceof Conversation) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(Conversation::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(Conversation::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?Conversation
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function findByUser(int $userId, int $limit = 20, int $offset = 0): array
    {
        return $this->findBy(['creator_id' => $userId], ['updated_at' => 'DESC'], $limit, $offset);
    }

    public function findByParticipants(int $userOneId, int $userTwoId): ?Conversation
    {
        $conversations = $this->findBy(['creator_id' => $userOneId]);
        foreach ($conversations as $conversation) {
            if ($conversation->creator_id === $userOneId || $conversation->creator_id === $userTwoId) {
                return $conversation;
            }
        }
        return null;
    }
}
