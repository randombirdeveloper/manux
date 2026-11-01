<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;

class GetCategoryListHandler implements QueryHandlerInterface
{
    private CategoryRepositoryInterface $categories;

    public function __construct(?CategoryRepositoryInterface $categories = null)
    {
        $this->categories = $categories ?? app(CategoryRepositoryInterface::class);
    }

    public function handle(object $query): array
    {
        if (!$query instanceof GetCategoryListQuery) {
            throw new \InvalidArgumentException('Expected instance of ' . GetCategoryListQuery::class);
        }

        if ($query->parentId !== null) {
            return $this->categories->findBy(['parent_id' => $query->parentId], ['sort_order' => 'ASC']);
        }

        return $this->categories->findBy([], ['sort_order' => 'ASC']);
    }
}
