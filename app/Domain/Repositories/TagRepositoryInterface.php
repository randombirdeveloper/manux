<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Tag;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface as CanonicalTagRepositoryInterface;

interface TagRepositoryInterface extends CanonicalTagRepositoryInterface, RepositoryInterface
{
    public function findPopular(int $limit = 20): array;
}
