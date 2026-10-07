<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Category;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Category;
use App\Domain\Repositories\CategoryRepositoryInterface;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class CreateCategoryHandler implements CommandHandlerInterface
{
    private CategoryRepositoryInterface $categories;
    private Validator $validator;

    public function __construct(?CategoryRepositoryInterface $categories = null, ?Validator $validator = null)
    {
        $this->categories = $categories ?? app(CategoryRepositoryInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): Category
    {
        if (!$command instanceof CreateCategoryCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . CreateCategoryCommand::class);
        }

        $errors = $this->validator->validate([
            'name' => $command->name,
        ], [
            'name' => 'required|min:2|max:100',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $command->name), '-'));
        $existing = $this->categories->findBySlug($slug);
        if ($existing !== null) {
            throw new ValidationException(['name' => [__('validation.unique')]]);
        }

        $category = new Category();
        $category->name = $command->name;
        $category->slug = $slug;
        $category->description = $command->description;
        $category->parent_id = $command->parentId;
        $category->sort_order = $command->sortOrder;
        $category->color = $command->color;
        $category->icon = $command->icon;

        $this->categories->save($category);

        if (function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)) {
            app(\App\Cache\HybridCacheManager::class)->flushTags(['categories']);
        }

        return $category;
    }
}
