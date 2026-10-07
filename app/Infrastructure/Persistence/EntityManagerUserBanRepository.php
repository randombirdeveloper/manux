<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\UserBan;
use App\Domain\Repositories\UserBanRepositoryInterface;

class EntityManagerUserBanRepository implements UserBanRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

    public function find(int $id): ?object
    {
        return $this->em->find(UserBan::class, $id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(UserBan::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(UserBan::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?object
    {
        $res = $this->findBy($criteria, null, 1);
        return $res[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function findActiveSiteBan(int $userId): ?UserBan
    {
        $bans = $this->findBy(['user_id' => $userId, 'scope' => UserBan::SCOPE_SITE]);
        foreach ($bans as $ban) {
            if ($ban instanceof UserBan && $ban->isActive()) {
                return $ban;
            }
        }
        return null;
    }

    public function findActiveCategoryBan(int $userId, int $categoryId): ?UserBan
    {
        $bans = $this->findBy(['user_id' => $userId, 'scope' => UserBan::SCOPE_CATEGORY, 'category_id' => $categoryId]);
        foreach ($bans as $ban) {
            if ($ban instanceof UserBan && $ban->isActive()) {
                return $ban;
            }
        }
        return null;
    }

    public function findActiveBansByUser(int $userId): array
    {
        $bans = $this->findBy(['user_id' => $userId], ['created_at' => 'DESC']);
        $active = [];
        foreach ($bans as $ban) {
            if ($ban instanceof UserBan && $ban->isActive()) {
                $active[] = $ban;
            }
        }
        return $active;
    }

    public function findAllActive(int $limit = 50, int $offset = 0): array
    {
        $bans = $this->findBy(['revoked_at' => null], ['created_at' => 'DESC'], $limit, $offset);
        $active = [];
        foreach ($bans as $ban) {
            if ($ban instanceof UserBan && $ban->isActive()) {
                $active[] = $ban;
            }
        }
        return $active;
    }

    public function countActive(): int
    {
        return count($this->findAllActive(1000));
    }
}
