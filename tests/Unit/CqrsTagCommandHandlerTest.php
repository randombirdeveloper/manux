<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cqrs\Commands\Tag\CreateTagCommand;
use App\Cqrs\Commands\Tag\CreateTagHandler;
use App\Cqrs\Commands\Tag\DeleteTagCommand;
use App\Cqrs\Commands\Tag\DeleteTagHandler;
use App\Cqrs\Commands\Tag\UpdateTagCommand;
use App\Cqrs\Commands\Tag\UpdateTagHandler;
use App\Domain\Entities\Tag;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

class CqrsTagCommandHandlerTest extends TestCase
{
    private TagRepositoryInterface $tagRepo;

    protected function setUp(): void
    {
        $this->tagRepo = new class () implements TagRepositoryInterface {
            public array $items = [];
            private int $autoId = 1;

            public function find(int $id): ?Tag
            {
                return $this->items[$id] ?? null;
            }

            public function findAll(): array
            {
                return array_values($this->items);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values(array_filter($this->items, function (Tag $t) use ($criteria) {
                    foreach ($criteria as $k => $v) {
                        if (($t->$k ?? null) !== $v) {
                            return false;
                        }
                    }
                    return true;
                }));
            }

            public function findOneBy(array $criteria): ?Tag
            {
                $results = $this->findBy($criteria);
                return $results[0] ?? null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof Tag);
                if ($entity->id === null) {
                    $entity->id = $this->autoId++;
                }
                $this->items[$entity->id] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof Tag);
                unset($this->items[$entity->id]);
            }

            public function findBySlug(string $slug): ?Tag
            {
                return $this->findOneBy(['slug' => $slug]);
            }

            public function findPopular(int $limit = 20): array
            {
                $all = $this->findAll();
                usort($all, fn (Tag $a, Tag $b) => $b->thread_count <=> $a->thread_count);
                return array_slice($all, 0, $limit);
            }
        };
    }

    public function testCreateTagSuccessfully(): void
    {
        $handler = new CreateTagHandler($this->tagRepo);
        $tag = $handler->handle(new CreateTagCommand('PHP 8.3', '#10b981', 'code'));

        $this->assertInstanceOf(Tag::class, $tag);
        $this->assertSame('PHP 8.3', $tag->name);
        $this->assertSame('php-8-3', $tag->slug);
        $this->assertSame('#10b981', $tag->color);
    }

    public function testCreateDuplicateTagThrowsValidationException(): void
    {
        $handler = new CreateTagHandler($this->tagRepo);
        $handler->handle(new CreateTagCommand('Docker'));

        $this->expectException(ValidationException::class);
        $handler->handle(new CreateTagCommand('Docker'));
    }

    public function testUpdateTagSuccessfully(): void
    {
        $createHandler = new CreateTagHandler($this->tagRepo);
        $tag = $createHandler->handle(new CreateTagCommand('Laravel'));

        $updateHandler = new UpdateTagHandler($this->tagRepo);
        $updated = $updateHandler->handle(new UpdateTagCommand((int)$tag->id, 'Laravel 11', '#ef4444', 'box'));

        $this->assertSame('Laravel 11', $updated->name);
        $this->assertSame('laravel-11', $updated->slug);
        $this->assertSame('#ef4444', $updated->color);
    }

    public function testUpdateNonExistentTagThrowsNotFound(): void
    {
        $updateHandler = new UpdateTagHandler($this->tagRepo);

        $this->expectException(NotFoundException::class);
        $updateHandler->handle(new UpdateTagCommand(404, 'Ghost Tag'));
    }

    public function testDeleteTagSuccessfully(): void
    {
        $createHandler = new CreateTagHandler($this->tagRepo);
        $tag = $createHandler->handle(new CreateTagCommand('Deprecated'));

        $deleteHandler = new DeleteTagHandler($this->tagRepo);
        $result = $deleteHandler->handle(new DeleteTagCommand((int)$tag->id));

        $this->assertTrue($result);
        $this->assertNull($this->tagRepo->find((int)$tag->id));
    }
}
