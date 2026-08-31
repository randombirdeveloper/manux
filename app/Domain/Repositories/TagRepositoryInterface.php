<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Tag;

interface TagRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?Tag;

    public function findPopular(int $limit = 20): array;
}
