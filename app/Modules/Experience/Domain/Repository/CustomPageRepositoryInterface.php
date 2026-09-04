<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

use App\Plugins\PageBuilderPlugin\Entities\CustomPage;

interface CustomPageRepositoryInterface
{
    public function find(int $id): ?CustomPage;

    public function findPublishedBySlug(string $slug): ?CustomPage;

    public function findAll(): array;

    public function save(CustomPage $page): void;

    public function delete(CustomPage $page): void;
}
