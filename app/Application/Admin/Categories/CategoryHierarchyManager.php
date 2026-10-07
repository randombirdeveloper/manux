<?php

declare(strict_types=1);

namespace App\Application\Admin\Categories;

use App\Domain\Entities\Category;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;

final class CategoryHierarchyManager
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories
    ) {
    }

    public function reorder(array $orderIds, array $parentMap): bool
    {
        if ($orderIds === []) {
            return false;
        }

        $position = 1;
        foreach ($orderIds as $rawId) {
            $categoryId = (int)$rawId;
            $category = $this->categories->find($categoryId);
            if (!$category instanceof Category) {
                continue;
            }

            $category->order_position = $position++;
            if (array_key_exists($categoryId, $parentMap)) {
                $parentId = (int)$parentMap[$categoryId];
                $normalizedParentId = $parentId > 0 ? $parentId : null;
                if ($this->canAssignParent($categoryId, $normalizedParentId)) {
                    $category->parent_id = $normalizedParentId;
                }
            }
            $this->categories->save($category);
        }
        return true;
    }

    public function move(int $categoryId, string $direction): void
    {
        $category = $this->categories->find($categoryId);
        if (!$category instanceof Category) {
            return;
        }

        $siblings = array_filter(
            $this->categories->findAll(),
            static function (Category $candidate) use ($category): bool {
                if ($category->parent_id === null || $category->parent_id === 0) {
                    return $candidate->parent_id === null || $candidate->parent_id === 0;
                }
                return (int)$candidate->parent_id === (int)$category->parent_id;
            }
        );
        usort($siblings, static fn (Category $left, Category $right): int => $left->order_position <=> $right->order_position);

        $index = array_search($categoryId, array_map(static fn (Category $item): ?int => $item->id, $siblings), true);
        if (!is_int($index)) {
            return;
        }

        $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
        $other = $siblings[$targetIndex] ?? null;
        if (!$other instanceof Category) {
            return;
        }

        $currentPosition = $category->order_position;
        $category->order_position = $other->order_position;
        $other->order_position = $currentPosition;
        if ($category->order_position === $other->order_position) {
            if ($direction === 'up') {
                $category->order_position = max(1, $category->order_position - 1);
            } else {
                $other->order_position = $category->order_position + 1;
            }
        }

        $this->categories->save($category);
        $this->categories->save($other);
    }

    public function deleteCategory(Category $category, string $mode): void
    {
        if ($mode === 'cascade') {
            $this->cascadeDelete((int)$category->id, []);
            return;
        }

        foreach ($this->categories->findBy(['parent_id' => $category->id]) as $child) {
            if ($child instanceof Category) {
                $child->parent_id = $category->parent_id;
                $this->categories->save($child);
            }
        }
        $this->categories->delete($category);
    }

    public function canAssignParent(int $categoryId, ?int $parentId): bool
    {
        if ($parentId === null) {
            return true;
        }
        if ($parentId === $categoryId) {
            return false;
        }

        $visited = [];
        $currentId = $parentId;
        while ($currentId > 0 && !isset($visited[$currentId])) {
            if ($currentId === $categoryId) {
                return false;
            }
            $visited[$currentId] = true;
            $parent = $this->categories->find($currentId);
            if (!$parent instanceof Category) {
                return false;
            }
            if ($parent->parent_id === null) {
                return true;
            }
            $currentId = (int)$parent->parent_id;
        }

        return $currentId === 0;
    }

    private function cascadeDelete(int $categoryId, array $visited): void
    {
        if (isset($visited[$categoryId])) {
            return;
        }
        $visited[$categoryId] = true;

        foreach ($this->categories->findBy(['parent_id' => $categoryId]) as $child) {
            if ($child instanceof Category && $child->id !== null) {
                $this->cascadeDelete($child->id, $visited);
            }
        }

        $category = $this->categories->find($categoryId);
        if ($category instanceof Category) {
            $this->categories->delete($category);
        }
    }
}
