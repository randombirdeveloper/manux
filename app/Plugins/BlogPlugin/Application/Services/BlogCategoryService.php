<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Plugins\BlogPlugin\Domain\Entities\BlogCategory;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCategoryRepositoryInterface;
use InvalidArgumentException;

class BlogCategoryService
{
    public function __construct(
        private readonly BlogCategoryRepositoryInterface $categoryRepo,
        private readonly BlogSlugService $slugService
    ) {
    }

    public function getTree(string $tenantId = 'default'): array
    {
        return $this->categoryRepo->getTree($tenantId);
    }

    public function getAll(string $tenantId = 'default'): array
    {
        return $this->categoryRepo->all($tenantId);
    }

    public function getById(int $id): ?BlogCategory
    {
        return $this->categoryRepo->findById($id);
    }

    public function getBySlug(string $slug, string $tenantId = 'default'): ?BlogCategory
    {
        return $this->categoryRepo->findBySlug($slug, $tenantId);
    }

    public function createCategory(array $data, string $tenantId = 'default'): BlogCategory
    {
        $name = trim((string)($data['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('blog.validation.category_name_required');
        }

        $slug = !empty($data['slug']) ? $this->slugService->slugify((string)$data['slug']) : $this->slugService->slugify($name);
        $parentId = isset($data['parent_id']) && (int)$data['parent_id'] > 0 ? (int)$data['parent_id'] : null;

        if ($parentId !== null) {
            $parent = $this->categoryRepo->findById($parentId);
            if ($parent === null) {
                throw new InvalidArgumentException('blog.validation.invalid_parent_category');
            }
        }

        $now = date('Y-m-d H:i:s');
        $category = new BlogCategory(
            null,
            $tenantId,
            $parentId,
            $name,
            $slug,
            isset($data['description']) ? (string)$data['description'] : null,
            (string)($data['color'] ?? '#6366f1'),
            (int)($data['display_order'] ?? 0),
            $now,
            $now
        );

        $id = $this->categoryRepo->save($category);
        $category->setId($id);

        return $category;
    }

    public function updateCategory(int $id, array $data, string $tenantId = 'default'): BlogCategory
    {
        $category = $this->categoryRepo->findById($id);
        if ($category === null || $category->getTenantId() !== $tenantId) {
            throw new InvalidArgumentException('blog.errors.category_not_found');
        }

        $parentId = isset($data['parent_id']) && (int)$data['parent_id'] > 0 ? (int)$data['parent_id'] : null;

        if ($parentId !== null) {
            if ($parentId === $id) {
                throw new InvalidArgumentException('blog.validation.cannot_be_own_parent');
            }
            $this->validateNoCycles($id, $parentId, $tenantId);
        }

        $name = trim((string)($data['name'] ?? $category->getName()));
        $slug = !empty($data['slug']) ? $this->slugService->slugify((string)$data['slug']) : $category->getSlug();

        $category->setName($name);
        $category->setSlug($slug);
        $category->setParentId($parentId);
        $category->setDescription(isset($data['description']) ? (string)$data['description'] : $category->getDescription());
        $category->setColor((string)($data['color'] ?? $category->getColor()));
        $category->setDisplayOrder((int)($data['display_order'] ?? $category->getDisplayOrder()));
        $category->setUpdatedAt(date('Y-m-d H:i:s'));

        $this->categoryRepo->update($category);

        return $category;
    }

    public function deleteCategory(int $id, ?int $reassignToId = null, string $tenantId = 'default'): bool
    {
        $category = $this->categoryRepo->findById($id);
        if ($category === null || $category->getTenantId() !== $tenantId) {
            return false;
        }

        if ($reassignToId !== null && $reassignToId > 0 && $reassignToId !== $id) {
            $target = $this->categoryRepo->findById($reassignToId);
            if ($target !== null) {
                $this->categoryRepo->reassignPosts($id, $reassignToId);
            }
        }

        return $this->categoryRepo->delete($id);
    }

    private function validateNoCycles(int $categoryId, int $newParentId, string $tenantId): void
    {
        $current = $newParentId;
        $visited = [$categoryId => true];

        while ($current !== null && $current > 0) {
            if (isset($visited[$current])) {
                throw new InvalidArgumentException('blog.validation.cyclic_category_hierarchy');
            }
            $visited[$current] = true;

            $parentObj = $this->categoryRepo->findById($current);
            if ($parentObj === null) {
                break;
            }
            $current = $parentObj->getParentId();
        }
    }
}
