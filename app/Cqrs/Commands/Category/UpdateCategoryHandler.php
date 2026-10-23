<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Category;

use App\Core\Container;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Category;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Validation\Validator;

class UpdateCategoryHandler implements CommandHandlerInterface
{
    private CategoryRepositoryInterface $categories;
    private Validator $validator;

    public function __construct(?CategoryRepositoryInterface $categories = null, ?Validator $validator = null)
    {
        $container = Container::getInstance();
        $this->categories = $categories ?? $container->get(CategoryRepositoryInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): Category
    {
        if (!$command instanceof UpdateCategoryCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . UpdateCategoryCommand::class);
        }

        $errors = $this->validator->validate([
            'name' => $command->name,
        ], [
            'name' => 'required|min:2|max:100',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $category = $this->categories->find($command->id);
        if ($category === null) {
            throw new NotFoundException(__('errors.not_found'));
        }

        if (!$category instanceof Category) {
            throw new \RuntimeException('Expected instance of ' . Category::class);
        }

        $category->name = $command->name;
        $category->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $command->name), '-'));
        $category->description = $command->description;
        $category->parent_id = $command->parentId;
        $category->sort_order = $command->sortOrder;
        $category->color = $command->color;
        $category->icon = $command->icon;
        if ($command->hasImagePatch || $command->image !== null) {
            $category->image = $command->image;
        }
        if ($command->hasBannerImagePatch || $command->bannerImage !== null) {
            $category->banner_image = $command->bannerImage;
        }
        if ($command->orderPosition !== null) {
            $category->order_position = $command->orderPosition;
        }

        $this->categories->save($category);

        $container = Container::getInstance();
        if ($container !== null && $container->has(\App\Cache\HybridCacheManager::class)) {
            $container->get(\App\Cache\HybridCacheManager::class)->flushTags(['categories']);
        }

        return $category;
    }
}
