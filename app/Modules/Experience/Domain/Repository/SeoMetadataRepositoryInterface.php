<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

interface SeoMetadataRepositoryInterface
{
    public function findByThread(int $threadId): ?object;

    public function save(object $metadata): void;

    public function delete(object $metadata): void;

    public function findSiteSeo(string $page = 'global'): ?array;

    public function saveSiteSeo(string $page, array $data): void;

    public function findCategorySeo(int $categoryId): ?array;

    public function saveCategorySeo(int $categoryId, array $data): void;

    public function deleteCategorySeo(int $categoryId): void;

    public function findThreadSeo(int $threadId): ?array;

    public function saveThreadSeo(int $threadId, array $data): void;

    public function deleteThreadSeo(int $threadId): void;
}
