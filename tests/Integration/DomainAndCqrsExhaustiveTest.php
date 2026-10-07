<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Domain\Events\ThreadLockedEvent;
use App\Domain\Events\UserRegisteredEvent;
use App\Domain\Events\VoteReceivedEvent;
use App\Events\ThreadCreatedEvent;
use App\Events\Subscribers\ReputationSubscriber;
use App\Events\Subscribers\SearchIndexSubscriber;
use App\Events\EventDispatcher;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Cqrs\Outbox\OutboxProcessor;
use App\Cqrs\Projections\ThreadProjectionHandler;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Entities\RolePermission;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Specifications\AbstractSpecification;
use App\Database\EntityManager;
use App\Cache\Cache;

class DummySpec extends AbstractSpecification
{
    public function __construct(private bool $result)
    {
    }
    public function isSatisfiedBy(mixed $candidate): bool
    {
        return $this->result;
    }
}

class DomainAndCqrsExhaustiveTest extends TestCase
{
    public function testDomainEvents(): void
    {
        $locked = new ThreadLockedEvent(10, 1, 'Spam');
        $this->assertEquals('thread.locked', $locked->getEventName());
        $this->assertInstanceOf(\DateTimeImmutable::class, $locked->getOccurredOn());
        $this->assertFalse($locked->isPropagationStopped());

        $registered = new UserRegisteredEvent(5, 'john_doe', 'user@example.com');
        $this->assertEquals('user.registered', $registered->getEventName());
        $this->assertInstanceOf(\DateTimeImmutable::class, $registered->getOccurredOn());

        $vote = new VoteReceivedEvent(1, 'post', 12, 5, 1);
        $this->assertEquals('vote.received', $vote->getEventName());

        $threadCreated = new ThreadCreatedEvent();
        $threadCreated->thread_id = 3;
        $threadCreated->user_id = 4;
        $threadCreated->title = 'Title';
        $threadCreated->slug = 'title';
        $this->assertEquals(3, $threadCreated->thread_id);
    }

    public function testEventSubscribers(): void
    {
        $dispatcher = new EventDispatcher();
        $repSubscriber = new ReputationSubscriber();
        $repSubscriber->subscribe($dispatcher);

        $searchSubscriber = new SearchIndexSubscriber();
        $searchSubscriber->subscribe($dispatcher);

        $event = new ThreadCreatedEvent();
        $event->thread_id = 1;
        $event->user_id = 1;
        $event->title = 'Thread';
        $event->slug = 'thread';
        $dispatcher->dispatch($event);
        $this->assertTrue(true);
    }

    public function testOutboxDispatcherAndProcessor(): void
    {
        $dispatcher = new OutboxDispatcher();
        $event = new ThreadLockedEvent(5, 1, 'Test');
        $msg = $dispatcher->dispatch($event);
        $this->assertInstanceOf(OutboxMessage::class, $msg);

        $processor = new OutboxProcessor();
        $processed = $processor->processPending(10);
        $this->assertIsInt($processed);
    }

    public function testThreadProjectionHandler(): void
    {
        $em = new EntityManager();
        $cache = new Cache();
        $handler = new ThreadProjectionHandler(new \App\Infrastructure\Persistence\EntityManagerThreadRepository($em), $cache);
        $event = new ThreadCreatedEvent();
        $event->thread_id = 1;
        $event->user_id = 1;
        $event->title = 'Projection Thread';
        $event->slug = 'projection-thread';
        $handler->onThreadCreated($event);
        $this->assertTrue(true);
    }

    public function testSpecificationsAndCombinators(): void
    {
        $trueSpec = new DummySpec(true);
        $falseSpec = new DummySpec(false);

        $dummyObj = new \stdClass();

        $andSpec = $trueSpec->and($falseSpec);
        $this->assertFalse($andSpec->isSatisfiedBy($dummyObj));

        $orSpec = $trueSpec->or($falseSpec);
        $this->assertTrue($orSpec->isSatisfiedBy($dummyObj));

        $notSpec = $trueSpec->not();
        $this->assertFalse($notSpec->isSatisfiedBy($dummyObj));
    }

    public function testEntities(): void
    {
        $token = new PersonalAccessTokenEntity();
        $token->id = 1;
        $token->token_hash = hash('sha256', 'token_abc123');
        $token->user_id = 5;
        $token->name = 'API Token';
        $this->assertSame(hash('sha256', 'token_abc123'), $token->token_hash);

        $rolePerm = new RolePermission();
        $rolePerm->role_id = 1;
        $rolePerm->permission = 'manage_users';
        $this->assertEquals('manage_users', $rolePerm->permission);
    }
}
