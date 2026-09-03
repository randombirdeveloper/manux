<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\PostRevision;

interface PostRevisionRepositoryInterface
{
    public function findByPost(int $postId): array;

    public function findLatestByPost(int $postId): ?PostRevision;

    public function save(PostRevision $revision): void;
}
