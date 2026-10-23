<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Category;

use App\Core\Container;
use App\Cqrs\CommandHandlerInterface;
use App\Exceptions\NotFoundException;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;

class DeleteCategoryHandler implements CommandHandlerInterface
{
    private CategoryRepositoryInterface $categories;

    public function __construct(?CategoryRepositoryInterface $categories = null)
    {
        $container = Container::getInstance();
        $this->categories = $categories ?? $container->get(CategoryRepositoryInterface::class);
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

        $container = Container::getInstance();
        if ($container !== null && $container->has(\App\Cache\HybridCacheManager::class)) {
            $container->get(\App\Cache\HybridCacheManager::class)->flushTags(['categories']);
        }

        return true;
    }
}
