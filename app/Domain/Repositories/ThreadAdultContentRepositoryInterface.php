<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\ThreadAdultContent;

interface ThreadAdultContentRepositoryInterface extends RepositoryInterface
{
    public function findByThread(int $threadId): ?ThreadAdultContent;

    public function isAdult(int $threadId): bool;

    public function setAdult(int $threadId, bool $isAdult, ?int $markedBy = null): void;

    public function getAdultThreadIds(array $threadIds): array;
}
