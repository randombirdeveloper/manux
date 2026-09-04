<?php

declare(strict_types=1);

namespace App\Cqrs\Queries\Admin;

use App\Domain\Entities\Category;
use App\Domain\Entities\CategoryRoleAccess;
use App\Modules\Forum\Domain\Repository\CategoryAccessRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;

final class CategoryQueryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly CategoryAccessRepositoryInterface $access
    ) {
    }

    public function getCategoriesSortedByOrder(): array
    {
        $allCategories = $this->categories->findAll();
        usort($allCategories, static fn (Category $a, Category $b): int => $a->order_position <=> $b->order_position);
        return $allCategories;
    }

    public function getCategoryById(int $id): ?Category
    {
        $category = $this->categories->find($id);
        return $category instanceof Category ? $category : null;
    }

    public function getCategoryTreeList(): array
    {
        $categories = $this->getCategoriesSortedByOrder();
        return $this->buildTreeList($categories);
    }

    public function getCategoryRoleAccessMap(): array
    {
        $accessRecords = $this->access->findAll();
        $map = [];

        foreach ($accessRecords as $record) {
            if (!$record instanceof CategoryRoleAccess || $record->category_id <= 0 || $record->role === '') {
                continue;
            }

            $map[$record->category_id][] = $record->role;
        }

        return $map;
    }

    private function buildTreeList(array $categories, ?int $parentId = null, int $depth = 0): array
    {
        $tree = [];
        foreach ($categories as $cat) {
            if (!$cat instanceof Category) {
                continue;
            }
            $catParent = $cat->parent_id !== null ? (int)$cat->parent_id : null;
            if ($catParent === $parentId) {
                $item = clone $cat;
                $item->depth = $depth;
                $tree[] = $item;
                $children = $this->buildTreeList($categories, (int)$cat->id, $depth + 1);
                foreach ($children as $child) {
                    $tree[] = $child;
                }
            }
        }
        return $tree;
    }
}
