<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\LayoutRevision;

interface LayoutRevisionRepositoryInterface
{
    public function findByLayout(int $layoutId): array;

    public function findLatest(int $layoutId): ?LayoutRevision;

    public function save(LayoutRevision $revision): void;
}
