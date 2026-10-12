<?php

declare(strict_types=1);

namespace App\Application\Admin\Categories;

use App\Domain\Entities\Category;
use App\Modules\Forum\Domain\Repository\CategoryAccessRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class CategoryCommandService
{
    private CategoryHierarchyManager $hierarchy;

    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly CategoryAccessRepositoryInterface $access,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
        $this->hierarchy = new CategoryHierarchyManager($this->categories);
    }

    public function create(CategoryWriteData $data): Category
    {
        return $this->transactional(function () use ($data): Category {
            $category = new Category();
            $this->applyWriteData($category, $data, true);
            $this->categories->save($category);

            if ($category->id !== null) {
                $this->access->syncRoles($category->id, $data->roles);
            }

            return $category;
        });
    }

    public function update(int $categoryId, CategoryWriteData $data): ?Category
    {
        return $this->transactional(function () use ($categoryId, $data): ?Category {
            $category = $this->categories->find($categoryId);
            if (!$category instanceof Category) {
                return null;
            }

            $this->applyWriteData($category, $data, false);
            $this->categories->save($category);
            if ($data->rolesWereProvided) {
                $this->access->syncRoles($categoryId, $data->roles);
            }
            return $category;
        });
    }

    public function updateParent(int $categoryId, ?int $parentId): bool
    {
        return $this->transactional(function () use ($categoryId, $parentId): bool {
            $category = $this->categories->find($categoryId);
            if (!$category instanceof Category || !$this->hierarchy->canAssignParent($categoryId, $parentId)) {
                return false;
            }

            $category->parent_id = $parentId;
            $this->categories->save($category);
            return true;
        });
    }

    public function reorder(array $orderIds, array $parentMap): bool
    {
        return $this->transactional(fn (): bool => $this->hierarchy->reorder($orderIds, $parentMap));
    }

    public function move(int $categoryId, string $direction): void
    {
        $this->transactional(fn () => $this->hierarchy->move($categoryId, $direction));
    }

    public function bulk(string $action, array $ids, array $parameters): void
    {
        $this->transactional(function () use ($action, $ids, $parameters): void {
            foreach (array_unique(array_map('intval', $ids)) as $categoryId) {
                $category = $this->categories->find($categoryId);
                if (!$category instanceof Category) {
                    continue;
                }

                if ($action === 'activate' || $action === 'deactivate') {
                    $category->is_active = $action === 'activate';
                    $this->categories->save($category);
                    continue;
                }

                if ($action === 'set_popular' || $action === 'unset_popular') {
                    $category->is_popular = $action === 'set_popular';
                    $this->categories->save($category);
                    continue;
                }

                if ($action === 'delete') {
                    $this->hierarchy->deleteCategory($category, (string)($parameters['delete_mode'] ?? 'reassign'));
                    continue;
                }

                if ($action === 'set_parent') {
                    $rawParentId = (int)($parameters['target_parent_id'] ?? 0);
                    $parentId = $rawParentId > 0 ? $rawParentId : null;
                    if ($this->hierarchy->canAssignParent($categoryId, $parentId)) {
                        $category->parent_id = $parentId;
                        $this->categories->save($category);
                    }
                    continue;
                }

                if ($action === 'set_roles') {
                    $accessType = (string)($parameters['target_access_type'] ?? 'whitelist');
                    if (in_array($accessType, ['whitelist', 'blacklist'], true)) {
                        $category->access_type = $accessType;
                        $this->categories->save($category);
                    }
                    $this->access->syncRoles($categoryId, (array)($parameters['target_roles'] ?? []));
                }
            }
        });
    }

    public function delete(int $categoryId, string $mode): void
    {
        $this->transactional(function () use ($categoryId, $mode): void {
            $category = $this->categories->find($categoryId);
            if (!$category instanceof Category) {
                return;
            }
            $this->hierarchy->deleteCategory($category, $mode);
        });
    }

    private function transactional(callable $callback): mixed
    {
        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }
        return $callback();
    }

    private function applyWriteData(Category $category, CategoryWriteData $data, bool $creating): void
    {
        if ($creating || $data->name !== '') {
            $category->name = $data->name;
        }
        if ($creating || $data->slug !== null) {
            $category->slug = $this->normalizeSlug($data->slug ?? $category->name);
        }
        $category->description = $data->description;

        if ($data->parentId === null || $this->hierarchy->canAssignParent((int)($category->id ?? 0), $data->parentId)) {
            $category->parent_id = $data->parentId;
        }
        if ($creating || $data->icon !== null) {
            $category->icon = $data->icon ?? 'fa-folder';
        }
        if ($data->imageWasProvided) {
            $category->image = $data->image;
        }
        if ($data->bannerImageWasProvided) {
            $category->banner_image = $data->bannerImage;
        }
        if ($creating || $data->iconType !== null) {
            $category->icon_type = $data->iconType ?? 'emoji';
        }
        if ($creating || $data->layoutType !== null) {
            $category->layout_type = $data->layoutType ?? 'large';
        }
        if ($creating || $data->orderPosition !== null) {
            $category->order_position = $data->orderPosition ?? 0;
        }
        if ($creating || $data->accessType !== null) {
            $category->access_type = in_array($data->accessType, ['whitelist', 'blacklist'], true)
                ? $data->accessType
                : 'whitelist';
        }
        $category->is_active = $data->active;
        $category->is_popular = $data->isPopular;
        $category->show_on_homepage = $data->showOnHomepage;
        $category->homepage_order = $data->homepageOrder;
        $category->homepage_variant = in_array($data->homepageVariant, ['standard', 'anime'], true) ? $data->homepageVariant : 'standard';
        $category->homepage_label = $data->homepageLabel;
        if ($data->sectionKey !== null) {
            $category->section_key = $data->sectionKey;
        }
        if ($data->allowedContentTypes !== null) {
            $category->allowed_content_types = $data->allowedContentTypes;
        }
    }

    private function normalizeSlug(string $source): string
    {
        $characters = ['İ' => 'i', 'I' => 'i', 'ı' => 'i', 'Ğ' => 'g', 'ğ' => 'g', 'Ü' => 'u', 'ü' => 'u', 'Ş' => 's', 'ş' => 's', 'Ö' => 'o', 'ö' => 'o', 'Ç' => 'c', 'ç' => 'c'];
        $normalized = strtr($source, $characters);
        return strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $normalized), '-'));
    }
}
