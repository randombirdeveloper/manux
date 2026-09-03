<?php

declare(strict_types=1);

namespace App\Application\Admin\Categories;

interface CategorySeoWriterInterface
{
    public function saveSeoForCategory(int $categoryId, array $data): void;

    public function deleteSeoForCategory(int $categoryId): void;
}
