<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Category;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Repositories\CategoryRepositoryInterface;
use App\Exceptions\NotFoundException;

class DeleteCategoryHandler implements CommandHandlerInterface
{
    private CategoryRepositoryInterface $categories;

    public function __construct(?CategoryRepositoryInterface $categories = null)
    {
        $this->categories = $categories ?? app(CategoryRepositoryInterface::class);
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof DeleteCategoryCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . DeleteCategoryCommand::class);
        }

        $category = $this->categories->find($command->id);
        if ($category === null) {
            throw new NotFoundException(__('errors.not_found'));
        }

        $this->categories->delete($category);

        if (function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)) {
            app(\App\Cache\HybridCacheManager::class)->flushTags(['categories']);
        }

        return true;
    }
}
