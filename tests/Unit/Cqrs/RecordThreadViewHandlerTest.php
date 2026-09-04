<?php

declare(strict_types=1);

namespace Tests\Unit\Cqrs;

use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Cqrs\Commands\RecordThreadViewHandler;
use App\Domain\Entities\Thread;
use App\Exceptions\NotFoundException;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class RecordThreadViewHandlerTest extends TestCase
{
    private FakeEntityStore $store;
    private Translator $translator;
    private RecordThreadViewHandler $handler;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
        $this->translator = new Translator();
        $threadRepo = new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->store);
        $this->handler = new RecordThreadViewHandler($threadRepo, $this->translator);
    }

    public function testMissingThreadThrowsNotFoundException(): void
    {
        $this->expectException(NotFoundException::class);

        $command = new RecordThreadViewCommand(404);
        $this->handler->handle($command);
    }

    public function testExistingThreadIncrementsViewCountAtomically(): void
    {
        $thread = new Thread();
        $thread->id = 10;
        $thread->views = 5;
        $this->store->save($thread);

        $command = new RecordThreadViewCommand(10);
        $result = $this->handler->handle($command);

        self::assertSame(6, $result->views);

        $secondRun = $this->handler->handle($command);
        self::assertSame(7, $secondRun->views);

        $saved = $this->store->find(Thread::class, 10);
        self::assertInstanceOf(Thread::class, $saved);
        self::assertSame(7, $saved->views);
    }
}
