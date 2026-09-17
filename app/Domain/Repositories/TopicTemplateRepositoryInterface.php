<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\TopicTemplate;

interface TopicTemplateRepositoryInterface
{
    public function findById(int $id): ?TopicTemplate;

    public function findDefaultByCategory(int $categoryId, string|int $tenantId = 'default'): ?TopicTemplate;

    public function findActiveByCategory(int $categoryId, string|int $tenantId = 'default'): array;

    public function save(TopicTemplate $template): TopicTemplate;

    public function delete(int $id): bool;
}
