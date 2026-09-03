<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Admin\Categories\CategorySeoWriterInterface;

final class NullCategorySeoWriter implements CategorySeoWriterInterface
{
    public function saveSeoForCategory(int $categoryId, array $data): void
    {
    }

    public function deleteSeoForCategory(int $categoryId): void
    {
    }
}
