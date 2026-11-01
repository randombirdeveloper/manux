<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cqrs\Commands\Badge\CreateBadgeCommand;
use App\Cqrs\Commands\Badge\CreateBadgeHandler;
use App\Cqrs\Commands\Badge\DeleteBadgeCommand;
use App\Cqrs\Commands\Badge\DeleteBadgeHandler;
use App\Cqrs\Commands\Badge\UpdateBadgeCommand;
use App\Cqrs\Commands\Badge\UpdateBadgeHandler;
use App\Domain\Entities\Badge;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

class CqrsBadgeCommandHandlerTest extends TestCase
{
    private BadgeRepositoryInterface $badgeRepo;

    protected function setUp(): void
    {
        $this->badgeRepo = new class () implements BadgeRepositoryInterface {
            public array $items = [];
            private int $autoId = 1;

            public function find(int $id): ?Badge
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

            public function findOneBy(array $criteria): ?Badge
            {
                return $this->findAll()[0] ?? null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof Badge);
                if ($entity->id === null) {
                    $entity->id = $this->autoId++;
                }
                $this->items[$entity->id] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof Badge);
                unset($this->items[$entity->id]);
            }

            public function findActive(): array
            {
                return array_values(array_filter($this->items, fn (Badge $b) => !empty($b->is_active)));
            }

            public function findByMinReputation(int $reputation): array
            {
                return array_values(array_filter($this->items, fn (Badge $b) => $b->min_reputation <= $reputation));
            }

            public function findByUser(int $userId): array
            {
                return $this->findAll();
            }
        };
    }

    public function testCreateBadgeSuccessfully(): void
    {
        $handler = new CreateBadgeHandler($this->badgeRepo);
        $badge = $handler->handle(new CreateBadgeCommand('Gold Contributor', 'Awarded for 500+ rep', 'shield', 500));

        $this->assertInstanceOf(Badge::class, $badge);
        $this->assertSame('Gold Contributor', $badge->name);
        $this->assertSame(500, $badge->min_reputation);
    }

    public function testCreateBadgeInvalidDataThrowsValidation(): void
    {
        $handler = new CreateBadgeHandler($this->badgeRepo);

        $this->expectException(ValidationException::class);
        $handler->handle(new CreateBadgeCommand('A', 'Short'));
    }

    public function testUpdateBadgeSuccessfully(): void
    {
        $createHandler = new CreateBadgeHandler($this->badgeRepo);
        $badge = $createHandler->handle(new CreateBadgeCommand('Silver Contributor', '200 rep', 'award', 200));

        $updateHandler = new UpdateBadgeHandler($this->badgeRepo);
        $updated = $updateHandler->handle(new UpdateBadgeCommand((int)$badge->id, 'Platinum Contributor', '1000 rep', 'crown', 1000));

        $this->assertSame('Platinum Contributor', $updated->name);
        $this->assertSame(1000, $updated->min_reputation);
    }

    public function testUpdateNonExistentBadgeThrowsNotFound(): void
    {
        $updateHandler = new UpdateBadgeHandler($this->badgeRepo);

        $this->expectException(NotFoundException::class);
        $updateHandler->handle(new UpdateBadgeCommand(888, 'Missing Badge'));
    }

    public function testDeleteBadgeSuccessfully(): void
    {
        $createHandler = new CreateBadgeHandler($this->badgeRepo);
        $badge = $createHandler->handle(new CreateBadgeCommand('Obsolete Badge'));

        $deleteHandler = new DeleteBadgeHandler($this->badgeRepo);
        $result = $deleteHandler->handle(new DeleteBadgeCommand((int)$badge->id));

        $this->assertTrue($result);
        $this->assertNull($this->badgeRepo->find((int)$badge->id));
    }
}
