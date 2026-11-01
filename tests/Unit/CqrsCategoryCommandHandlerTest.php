<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cqrs\Commands\Category\CreateCategoryCommand;
use App\Cqrs\Commands\Category\CreateCategoryHandler;
use App\Cqrs\Commands\Category\DeleteCategoryCommand;
use App\Cqrs\Commands\Category\DeleteCategoryHandler;
use App\Cqrs\Commands\Category\UpdateCategoryCommand;
use App\Cqrs\Commands\Category\UpdateCategoryHandler;
use App\Domain\Entities\Category;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

class CqrsCategoryCommandHandlerTest extends TestCase
{
    private CategoryRepositoryInterface $catRepo;

    protected function setUp(): void
    {
        $this->catRepo = new class () implements CategoryRepositoryInterface {
            public array $items = [];
            private int $autoId = 1;

            public function find(int $id): ?Category
            {
                return $this->items[$id] ?? null;
            }

            public function findAll(): array
            {
                return array_values($this->items);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->items);
            }

            public function findOneBy(array $criteria): ?Category
            {
                $results = $this->findAll();
                return $results[0] ?? null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof Category);
                if ($entity->id === null) {
                    $entity->id = $this->autoId++;
                }
                $this->items[$entity->id] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof Category);
                unset($this->items[$entity->id]);
            }

            public function findBySlug(string $slug): ?Category
            {
                foreach ($this->items as $item) {
                    if ($item->slug === $slug) {
                        return $item;
                    }
                }
                return null;
            }
        };
    }

    public function testCreateCategorySuccessfully(): void
    {
        $handler = new CreateCategoryHandler($this->catRepo);
        $category = $handler->handle(new CreateCategoryCommand('General Discussion', 'Talk about anything', null, 1));

        $this->assertInstanceOf(Category::class, $category);
        $this->assertSame('General Discussion', $category->name);
        $this->assertSame('general-discussion', $category->slug);
    }

    public function testCreateDuplicateCategoryThrowsValidation(): void
    {
        $handler = new CreateCategoryHandler($this->catRepo);
        $handler->handle(new CreateCategoryCommand('Technology'));

        $this->expectException(ValidationException::class);
        $handler->handle(new CreateCategoryCommand('Technology'));
    }

    public function testUpdateCategorySuccessfully(): void
    {
        $createHandler = new CreateCategoryHandler($this->catRepo);
        $category = $createHandler->handle(new CreateCategoryCommand('News'));

        $updateHandler = new UpdateCategoryHandler($this->catRepo);
        $updated = $updateHandler->handle(new UpdateCategoryCommand((int)$category->id, 'Global News', 'Updated description'));

        $this->assertSame('Global News', $updated->name);
        $this->assertSame('global-news', $updated->slug);
    }

    public function testUpdateNonExistentCategoryThrowsNotFound(): void
    {
        $updateHandler = new UpdateCategoryHandler($this->catRepo);

        $this->expectException(NotFoundException::class);
        $updateHandler->handle(new UpdateCategoryCommand(555, 'Ghost'));
    }

    public function testDeleteCategorySuccessfully(): void
    {
        $createHandler = new CreateCategoryHandler($this->catRepo);
        $category = $createHandler->handle(new CreateCategoryCommand('To Be Deleted'));

        $deleteHandler = new DeleteCategoryHandler($this->catRepo);
        $result = $deleteHandler->handle(new DeleteCategoryCommand((int)$category->id));

        $this->assertTrue($result);
        $this->assertNull($this->catRepo->find((int)$category->id));
    }
}
