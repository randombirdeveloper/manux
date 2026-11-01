<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cqrs\Commands\Bookmark\ToggleBookmarkCommand;
use App\Cqrs\Commands\Bookmark\ToggleBookmarkHandler;
use App\Cqrs\Commands\Subscription\ToggleSubscriptionCommand;
use App\Cqrs\Commands\Subscription\ToggleSubscriptionHandler;
use App\Cqrs\Commands\Vote\CastVoteCommand;
use App\Cqrs\Commands\Vote\CastVoteHandler;
use App\Domain\Entities\Bookmark;
use App\Domain\Entities\ThreadSubscription;
use App\Domain\Entities\Vote;
use App\Domain\Repositories\BookmarkRepositoryInterface;
use App\Domain\Repositories\SubscriptionRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

class CqrsVoteBookmarkSubscriptionCommandHandlerTest extends TestCase
{
    public function testCastVoteSuccessfullyAndToggle(): void
    {
        $voteRepo = new class () implements VoteRepositoryInterface {
            public array $votes = [];

            public function find(int $id): ?Vote
            {
                return null;
            }

            public function findAll(): array
            {
                return array_values($this->votes);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->votes);
            }

            public function findOneBy(array $criteria): ?Vote
            {
                return null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof Vote);
                $key = "{$entity->user_id}_{$entity->votable_type}_{$entity->votable_id}";
                $this->votes[$key] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof Vote);
                $key = "{$entity->user_id}_{$entity->votable_type}_{$entity->votable_id}";
                unset($this->votes[$key]);
            }

            public function findByUserAndTarget(int $userId, string $votableType, int $votableId): ?Vote
            {
                $key = "{$userId}_{$votableType}_{$votableId}";
                return $this->votes[$key] ?? null;
            }

            public function sumByTarget(string $votableType, int $votableId): int
            {
                $sum = 0;
                foreach ($this->votes as $v) {
                    if ($v->votable_type === $votableType && $v->votable_id === $votableId) {
                        $sum += $v->value;
                    }
                }
                return $sum;
            }
        };

        $handler = new CastVoteHandler($voteRepo);
        $vote = $handler->handle(new CastVoteCommand(1, 'thread', 10, 1));

        $this->assertInstanceOf(Vote::class, $vote);
        $this->assertSame(1, $vote->value);
        $this->assertSame(1, $voteRepo->sumByTarget('thread', 10));

        $updatedVote = $handler->handle(new CastVoteCommand(1, 'thread', 10, -1));
        $this->assertSame(-1, $updatedVote->value);
        $this->assertSame(-1, $voteRepo->sumByTarget('thread', 10));
    }

    public function testCastVoteInvalidValueThrowsValidation(): void
    {
        $voteRepo = $this->createMock(VoteRepositoryInterface::class);
        $handler = new CastVoteHandler($voteRepo);

        $this->expectException(ValidationException::class);
        $handler->handle(new CastVoteCommand(1, 'thread', 10, 5));
    }

    public function testToggleBookmark(): void
    {
        $bookmarkRepo = new class () implements BookmarkRepositoryInterface {
            public array $items = [];

            public function find(int $id): ?object
            {
                return null;
            }

            public function findAll(): array
            {
                return array_values($this->items);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->items);
            }

            public function findOneBy(array $criteria): ?Bookmark
            {
                $key = "{$criteria['user_id']}_{$criteria['thread_id']}";
                return $this->items[$key] ?? null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof Bookmark);
                $key = "{$entity->user_id}_{$entity->thread_id}";
                $this->items[$key] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof Bookmark);
                $key = "{$entity->user_id}_{$entity->thread_id}";
                unset($this->items[$key]);
            }

            public function findByUser(int $userId, int $limit = 20, int $offset = 0): array
            {
                return array_values($this->items);
            }

            public function existsForUser(int $userId, int $threadId): bool
            {
                return isset($this->items["{$userId}_{$threadId}"]);
            }

            public function count(array $criteria = []): int
            {
                return count($this->items);
            }

            public function findWithThreadsByUser(int $userId, int $limit = 20, int $offset = 0): array
            {
                return [];
            }
        };

        $handler = new ToggleBookmarkHandler($bookmarkRepo);

        $added = $handler->handle(new ToggleBookmarkCommand(1, 42));
        $this->assertTrue($added);
        $this->assertTrue($bookmarkRepo->existsForUser(1, 42));

        $removed = $handler->handle(new ToggleBookmarkCommand(1, 42));
        $this->assertFalse($removed);
        $this->assertFalse($bookmarkRepo->existsForUser(1, 42));
    }

    public function testToggleSubscription(): void
    {
        $subRepo = new class () implements SubscriptionRepositoryInterface {
            public array $items = [];

            public function find(int $id): ?object
            {
                return null;
            }

            public function findAll(): array
            {
                return array_values($this->items);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->items);
            }

            public function findOneBy(array $criteria): ?ThreadSubscription
            {
                $key = "{$criteria['user_id']}_{$criteria['thread_id']}";
                return $this->items[$key] ?? null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof ThreadSubscription);
                $key = "{$entity->user_id}_{$entity->thread_id}";
                $this->items[$key] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof ThreadSubscription);
                $key = "{$entity->user_id}_{$entity->thread_id}";
                unset($this->items[$key]);
            }

            public function findByUser(int $userId, int $limit = 20, int $offset = 0): array
            {
                return array_values($this->items);
            }

            public function existsForUser(int $userId, int $threadId): bool
            {
                return isset($this->items["{$userId}_{$threadId}"]);
            }

            public function subscribersOfThread(int $threadId): array
            {
                return [1];
            }

            public function count(array $criteria = []): int
            {
                return count($this->items);
            }

            public function findWithThreadsByUser(int $userId, int $limit = 20, int $offset = 0): array
            {
                return [];
            }
        };

        $handler = new ToggleSubscriptionHandler($subRepo);

        $subscribed = $handler->handle(new ToggleSubscriptionCommand(1, 100));
        $this->assertTrue($subscribed);
        $this->assertTrue($subRepo->existsForUser(1, 100));

        $unsubscribed = $handler->handle(new ToggleSubscriptionCommand(1, 100));
        $this->assertFalse($unsubscribed);
        $this->assertFalse($subRepo->existsForUser(1, 100));
    }
}
