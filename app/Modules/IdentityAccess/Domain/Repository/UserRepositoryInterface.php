<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\User;
use App\Domain\Repositories\RepositoryInterface;

interface UserRepositoryInterface extends RepositoryInterface
{
    public function find(int $id): ?User;

    public function findAll(): array;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    public function findOneBy(array $criteria): ?User;

    public function findByEmail(string $email): ?User;

    public function findByUsername(string $username): ?User;

    public function save(object $user): void;

    public function delete(object $user): void;

    public function count(array $criteria = []): int;
}
