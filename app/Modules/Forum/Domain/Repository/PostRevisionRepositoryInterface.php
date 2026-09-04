<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

use App\Domain\Entities\PostRevision;

interface PostRevisionRepositoryInterface
{
    public function find(int $id): ?PostRevision;

    public function findAll(int $limit = 100): array;

    public function findByPost(int $postId): array;

    public function findLatestByPost(int $postId): ?PostRevision;

    public function save(PostRevision $revision): void;
}
