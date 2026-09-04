<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Repositories\ThreadPrefixRepositoryInterface;
use PDO;

class EntityManagerThreadPrefixRepository implements ThreadPrefixRepositoryInterface
{
    private EntityStoreInterface $em;
    private Connection $connection;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Connection $connection = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function find(int $id): ?ThreadPrefix
    {
        $result = $this->em->find(ThreadPrefix::class, $id);
        return ($result instanceof ThreadPrefix) ? $result : null;
    }

    public function findById(int $id): ?ThreadPrefix
    {
        return $this->find($id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(ThreadPrefix::class);
    }

    public function findActive(): array
    {
        return $this->findBy(['is_active' => 1]);
    }

    public function syncCategories(int $prefixId, array $categoryIds): void
    {
        $pdo = $this->connection->getPdo();
        $delCat = $pdo->prepare("DELETE FROM `thread_prefix_categories` WHERE `prefix_id` = ?");
        if ($delCat !== false) {
            $delCat->execute([$prefixId]);
        }
        if (!empty($categoryIds)) {
            $insCat = $pdo->prepare("INSERT OR IGNORE INTO `thread_prefix_categories` (`prefix_id`, `category_id`) VALUES (?, ?)");
            if ($insCat !== false) {
                foreach ($categoryIds as $catId) {
                    $insCat->execute([$prefixId, (int)$catId]);
                }
            }
        }
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(ThreadPrefix::class, $criteria, $orderBy ?? ['order_num' => 'ASC'], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?ThreadPrefix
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
        if ($entity instanceof ThreadPrefix && $entity->id !== null) {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("DELETE FROM `thread_prefix_categories` WHERE `prefix_id` = ?");
            if ($stmt !== false) {
                $stmt->execute([$entity->id]);
            }
            $stmtRole = $pdo->prepare("DELETE FROM `thread_prefix_roles` WHERE `prefix_id` = ?");
            if ($stmtRole !== false) {
                $stmtRole->execute([$entity->id]);
            }
        }
        $this->em->delete($entity);
    }

    public function findBySlug(string $slug): ?ThreadPrefix
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    public function findForCategory(int $categoryId, ?int $roleId = null): array
    {
        $all = $this->findBy(['is_active' => 1]);
        $matching = [];

        foreach ($all as $prefix) {
            if (!$prefix instanceof ThreadPrefix || $prefix->id === null) {
                continue;
            }
            $catIds = $this->getCategoryIds($prefix->id);
            if (!empty($catIds) && !in_array($categoryId, $catIds, true)) {
                continue;
            }

            if ($roleId !== null) {
                $roleIds = $this->getRoleIds($prefix->id);
                if (!empty($roleIds) && !in_array($roleId, $roleIds, true)) {
                    continue;
                }
            }

            $matching[] = $prefix;
        }

        return $matching;
    }

    public function saveWithRelations(ThreadPrefix $prefix, array $categoryIds = [], array $roleIds = []): void
    {
        $this->save($prefix);
        if ($prefix->id === null) {
            return;
        }

        $pdo = $this->connection->getPdo();

        $delCat = $pdo->prepare("DELETE FROM `thread_prefix_categories` WHERE `prefix_id` = ?");
        if ($delCat !== false) {
            $delCat->execute([$prefix->id]);
        }
        if (!empty($categoryIds)) {
            $insCat = $pdo->prepare("INSERT OR IGNORE INTO `thread_prefix_categories` (`prefix_id`, `category_id`) VALUES (?, ?)");
            if ($insCat !== false) {
                foreach ($categoryIds as $catId) {
                    $insCat->execute([$prefix->id, (int)$catId]);
                }
            }
        }

        $delRole = $pdo->prepare("DELETE FROM `thread_prefix_roles` WHERE `prefix_id` = ?");
        if ($delRole !== false) {
            $delRole->execute([$prefix->id]);
        }
        if (!empty($roleIds)) {
            $insRole = $pdo->prepare("INSERT OR IGNORE INTO `thread_prefix_roles` (`prefix_id`, `role_id`) VALUES (?, ?)");
            if ($insRole !== false) {
                foreach ($roleIds as $rId) {
                    $insRole->execute([$prefix->id, (int)$rId]);
                }
            }
        }
    }

    public function getCategoryIds(int $prefixId): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT `category_id` FROM `thread_prefix_categories` WHERE `prefix_id` = ?");
        if ($stmt === false) {
            return [];
        }
        $stmt->execute([$prefixId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getRoleIds(int $prefixId): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT `role_id` FROM `thread_prefix_roles` WHERE `prefix_id` = ?");
        if ($stmt === false) {
            return [];
        }
        $stmt->execute([$prefixId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
