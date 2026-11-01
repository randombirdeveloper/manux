<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cqrs\Commands\Notification\MarkAllNotificationsReadCommand;
use App\Cqrs\Commands\Notification\MarkAllNotificationsReadHandler;
use App\Cqrs\Commands\Notification\MarkNotificationReadCommand;
use App\Cqrs\Commands\Notification\MarkNotificationReadHandler;
use App\Domain\Entities\NotificationEntity;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use PHPUnit\Framework\TestCase;

class CqrsNotificationCommandHandlerTest extends TestCase
{
    private NotificationRepositoryInterface $notifRepo;

    protected function setUp(): void
    {
        $this->notifRepo = new class () implements NotificationRepositoryInterface {
            public array $items = [];
            private int $autoId = 1;

            public function find(int $id): ?NotificationEntity
            {
                return $this->items[$id] ?? null;
            }

            public function findAll(): array
            {
                return array_values($this->items);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values(array_filter($this->items, function (NotificationEntity $n) use ($criteria) {
                    foreach ($criteria as $k => $v) {
                        if (($n->$k ?? null) !== $v) {
                            return false;
                        }
                    }
                    return true;
                }));
            }

            public function findOneBy(array $criteria): ?NotificationEntity
            {
                $results = $this->findBy($criteria);
                return $results[0] ?? null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof NotificationEntity);
                if ($entity->id === null) {
                    $entity->id = $this->autoId++;
                }
                $this->items[$entity->id] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof NotificationEntity);
                unset($this->items[$entity->id]);
            }

            public function findUnreadByUser(int $userId, int $limit = 50): array
            {
                return array_values(array_filter($this->items, fn (NotificationEntity $n) => $n->user_id === $userId && $n->read_at === null));
            }

            public function markAsRead(int $notificationId): void
            {
                if (isset($this->items[$notificationId])) {
                    $this->items[$notificationId]->read_at = date('Y-m-d H:i:s');
                }
            }

            public function markAllAsReadForUser(int $userId): int
            {
                $count = 0;
                foreach ($this->items as $n) {
                    if ($n->user_id === $userId && $n->read_at === null) {
                        $n->read_at = date('Y-m-d H:i:s');
                        $count++;
                    }
                }
                return $count;
            }

            public function countUnreadByUser(int $userId): int
            {
                return count($this->findUnreadByUser($userId));
            }
        };

        $n1 = new NotificationEntity();
        $n1->user_id = 1;
        $n1->type = 'reply';
        $this->notifRepo->save($n1);

        $n2 = new NotificationEntity();
        $n2->user_id = 1;
        $n2->type = 'mention';
        $this->notifRepo->save($n2);

        $n3 = new NotificationEntity();
        $n3->user_id = 2;
        $n3->type = 'system';
        $this->notifRepo->save($n3);
    }

    public function testMarkSingleNotificationRead(): void
    {
        $handler = new MarkNotificationReadHandler($this->notifRepo);
        $result = $handler->handle(new MarkNotificationReadCommand(1, 1));

        $this->assertTrue($result);
        $this->assertNotNull($this->notifRepo->find(1)->read_at);
        $this->assertSame(1, $this->notifRepo->countUnreadByUser(1));
    }

    public function testMarkSingleNotificationNotFound(): void
    {
        $handler = new MarkNotificationReadHandler($this->notifRepo);

        $this->expectException(NotFoundException::class);
        $handler->handle(new MarkNotificationReadCommand(999, 1));
    }

    public function testMarkSingleNotificationForbidden(): void
    {
        $handler = new MarkNotificationReadHandler($this->notifRepo);

        $this->expectException(ForbiddenException::class);
        $handler->handle(new MarkNotificationReadCommand(1, 2));
    }

    public function testMarkAllNotificationsRead(): void
    {
        $handler = new MarkAllNotificationsReadHandler($this->notifRepo);
        $count = $handler->handle(new MarkAllNotificationsReadCommand(1));

        $this->assertSame(2, $count);
        $this->assertSame(0, $this->notifRepo->countUnreadByUser(1));
        $this->assertSame(1, $this->notifRepo->countUnreadByUser(2));
    }
}
