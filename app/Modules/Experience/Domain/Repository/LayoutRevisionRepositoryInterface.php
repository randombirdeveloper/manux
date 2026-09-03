<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

interface LayoutRevisionRepositoryInterface
{
    public function findByLayout(int $layoutId, int $limit = 20): array;

    public function findById(int $id): ?object;

    public function save(object $revision): void;
}
