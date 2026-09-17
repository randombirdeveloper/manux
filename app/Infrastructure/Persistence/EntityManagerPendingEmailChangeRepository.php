<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\EntityManager;
use App\Domain\Entities\PendingEmailChange;
use App\Domain\Repositories\PendingEmailChangeRepositoryInterface;

class EntityManagerPendingEmailChangeRepository implements PendingEmailChangeRepositoryInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : new EntityManager());
    }

    public function find(int $id): ?object
    {
        return $this->em->find(PendingEmailChange::class, $id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(PendingEmailChange::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(PendingEmailChange::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?object
    {
        return $this->em->findOneBy(PendingEmailChange::class, $criteria);
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function findActiveByUserId(int $userId): ?PendingEmailChange
    {
        $items = $this->findBy(
            ['user_id' => $userId],
            ['created_at' => 'DESC'],
            5
        );

        foreach ($items as $item) {
            if ($item instanceof PendingEmailChange && $item->isValid()) {
                return $item;
            }
        }

        return null;
    }

    public function findByTokenHash(string $tokenHash): ?PendingEmailChange
    {
        $result = $this->findOneBy(['token_hash' => $tokenHash]);
        return ($result instanceof PendingEmailChange) ? $result : null;
    }

    public function invalidatePreviousForUser(int $userId): void
    {
        $items = $this->findBy(['user_id' => $userId]);
        $now = date('Y-m-d H:i:s');
        foreach ($items as $item) {
            if ($item instanceof PendingEmailChange && $item->used_at === null) {
                $item->used_at = $now;
                $this->em->save($item);
            }
        }
    }

    public function markAsUsed(int $id): bool
    {
        $item = $this->find($id);
        if (!$item instanceof PendingEmailChange) {
            return false;
        }

        $item->used_at = date('Y-m-d H:i:s');
        $this->em->save($item);
        return true;
    }
}
