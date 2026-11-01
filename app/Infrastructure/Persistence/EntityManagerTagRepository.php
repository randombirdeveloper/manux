<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Tag;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;

class EntityManagerTagRepository implements TagRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

    public function find(int $id): ?Tag
    {
        $result = $this->em->find(Tag::class, $id);
        return ($result instanceof Tag) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(Tag::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(Tag::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?Tag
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

    public function findBySlug(string $slug): ?Tag
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    public function findPopular(int $limit = 20): array
    {
        return $this->findBy(['is_active' => true], ['thread_count' => 'DESC'], $limit);
    }
}
