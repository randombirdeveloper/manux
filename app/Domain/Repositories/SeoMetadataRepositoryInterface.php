<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface SeoMetadataRepositoryInterface
{
    public function findByThread(int $threadId): ?object;

    public function save(object $metadata): void;

    public function delete(object $metadata): void;
}
