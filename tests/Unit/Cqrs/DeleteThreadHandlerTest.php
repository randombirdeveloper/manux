<?php

declare(strict_types=1);

namespace Tests\Unit\Cqrs;

use App\Cqrs\Commands\DeleteThreadCommand;
use App\Cqrs\Commands\DeleteThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Entities\Thread;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeAuthorization;
use Tests\Support\FakeEntityStore;

final class DeleteThreadHandlerTest extends TestCase
{
    private FakeEntityStore $store;
    private FakeAuthorization $auth;
    private OutboxDispatcher $outbox;
    private Translator $translator;
    private DeleteThreadHandler $handler;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
        $this->auth = new FakeAuthorization();
        $this->outbox = new OutboxDispatcher(new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->store));
        $this->translator = new Translator();
        $threadRepo = new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->store);
        $this->handler = new DeleteThreadHandler(
            $threadRepo,
            $this->auth,
            $this->outbox,
            $this->translator
        );
    }

    public function testNonExistentThreadThrowsNotFoundException(): void
    {
        $this->expectException(NotFoundException::class);

        $command = new DeleteThreadCommand(999, 1);
        $this->handler->handle($command);
    }

    public function testUnauthorizedUserCannotDeleteThread(): void
    {
        $thread = new Thread();
        $thread->id = 12;
        $thread->user_id = 42;
        $thread->title = 'Thread Title';
        $thread->content = 'Thread content';
        $this->store->save($thread);

        $this->expectException(ForbiddenException::class);

        $command = new DeleteThreadCommand(12, 99);
        $this->handler->handle($command);
    }

    public function testOwnerCanDeleteThreadAndDispatchesOutboxEvent(): void
    {
        $thread = new Thread();
        $thread->id = 12;
        $thread->user_id = 42;
        $thread->title = 'Thread Title';
        $thread->content = 'Thread content';
        $this->store->save($thread);

        $this->auth->allow(42, 'thread.delete');

        $command = new DeleteThreadCommand(12, 42);
        $result = $this->handler->handle($command);

        self::assertSame(12, $result->id);
        self::assertNotNull($result->deleted_at);
        self::assertSame($result->deleted_at, $result->updated_at);

        $saved = $this->store->find(Thread::class, 12);
        self::assertInstanceOf(Thread::class, $saved);
        self::assertNotNull($saved->deleted_at);

        $messages = $this->store->findAll(OutboxMessage::class);
        self::assertCount(1, $messages);
        self::assertSame('App\Domain\Events\ThreadDeletedEvent', $messages[0]->event_name);
        self::assertStringContainsString('"threadId":12', $messages[0]->payload);
        self::assertStringContainsString('"deletedBy":42', $messages[0]->payload);
    }

    public function testModeratorWithPermissionCanDeleteAnyThread(): void
    {
        $thread = new Thread();
        $thread->id = 15;
        $thread->user_id = 55;
        $thread->title = 'Spam Thread';
        $thread->content = 'Spam content';
        $this->store->save($thread);

        $this->auth->allow(100, 'thread.delete_any');

        $command = new DeleteThreadCommand(15, 100);
        $result = $this->handler->handle($command);

        self::assertSame(15, $result->id);
        self::assertNotNull($result->deleted_at);

        $messages = $this->store->findAll(OutboxMessage::class);
        self::assertCount(1, $messages);
        self::assertStringContainsString('"deletedBy":100', $messages[0]->payload);
    }
}
