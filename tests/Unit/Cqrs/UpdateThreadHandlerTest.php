<?php

declare(strict_types=1);

namespace Tests\Unit\Cqrs;

use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Validation\Validator;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeAuthorization;
use Tests\Support\FakeEntityStore;

final class UpdateThreadHandlerTest extends TestCase
{
    private FakeEntityStore $store;
    private Validator $validator;
    private FakeAuthorization $auth;
    private OutboxDispatcher $outbox;
    private Translator $translator;
    private UpdateThreadHandler $handler;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
        $this->validator = new Validator($this->store);
        $this->auth = new FakeAuthorization();
        $this->outbox = new OutboxDispatcher(new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->store));
        $this->translator = new Translator();
        $threadRepo = new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->store);
        $prefixRepo = new \App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository($this->store);
        $postRepo = new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->store);
        $this->handler = new UpdateThreadHandler(
            $threadRepo,
            $this->validator,
            $this->auth,
            $this->outbox,
            $this->translator,
            $prefixRepo,
            $postRepo
        );
    }

    public function testValidationThrowsExceptionForShortTitle(): void
    {
        $this->expectException(ValidationException::class);

        $command = new UpdateThreadCommand(1, 10, 1, 'ab', 'Valid content here', null, false, false);
        $this->handler->handle($command);
    }

    public function testValidationThrowsExceptionForShortContent(): void
    {
        $this->expectException(ValidationException::class);

        $command = new UpdateThreadCommand(1, 10, 1, 'Valid Title', 'tiny', null, false, false);
        $this->handler->handle($command);
    }

    public function testThreadNotFoundThrowsNotFoundException(): void
    {
        $this->expectException(NotFoundException::class);

        $command = new UpdateThreadCommand(999, 10, 1, 'Valid Title', 'Valid content here', null, false, false);
        $this->handler->handle($command);
    }

    public function testUnauthorizedUserCannotEditThread(): void
    {
        $thread = new Thread();
        $thread->id = 5;
        $thread->user_id = 10;
        $thread->title = 'Initial Title';
        $thread->content = 'Initial content';
        $thread->category_id = 1;
        $this->store->save($thread);

        $this->expectException(ForbiddenException::class);

        $command = new UpdateThreadCommand(5, 20, 1, 'Updated Title', 'Updated content here', null, false, false);
        $this->handler->handle($command);
    }

    public function testAuthorizedUserCanEditOtherUserThreadWithPermission(): void
    {
        $thread = new Thread();
        $thread->id = 5;
        $thread->user_id = 10;
        $thread->title = 'Initial Title';
        $thread->content = 'Initial content';
        $thread->category_id = 1;
        $this->store->save($thread);

        $this->auth->allow(99, 'thread.edit_any');

        $command = new UpdateThreadCommand(5, 99, 2, 'Moderator Edit', 'Moderated content here', null, false, false);
        $updated = $this->handler->handle($command);

        self::assertSame(5, $updated->id);
        self::assertSame('Moderator Edit', $updated->title);
        self::assertSame(2, $updated->category_id);
    }

    public function testSuccessfulUpdateUpdatesThreadAndFirstPostWithSlugAndPrefixRules(): void
    {
        $prefix = new ThreadPrefix();
        $prefix->id = 3;
        $prefix->name = 'Solved';
        $prefix->auto_lock = true;
        $prefix->auto_pin = true;
        $this->store->save($prefix);

        $thread = new Thread();
        $thread->id = 7;
        $thread->user_id = 15;
        $thread->title = 'Old title';
        $thread->content = 'Old content';
        $thread->category_id = 1;
        $thread->is_locked = false;
        $thread->is_pinned = false;
        $this->store->save($thread);

        $post = new \App\Domain\Entities\Post();
        $post->id = 70;
        $post->thread_id = 7;
        $post->user_id = 15;
        $post->content = 'Old content';
        $this->store->save($post);

        $this->auth->allow(15, 'thread.edit');

        $command = new UpdateThreadCommand(
            7,
            15,
            2,
            '<script>alert("xss")</script> Yeni Konu',
            '<b>Bold text</b> content here',
            3,
            false,
            false
        );

        $result = $this->handler->handle($command);

        self::assertSame('<script>alert("xss")</script> Yeni Konu', $result->title);
        self::assertSame('<b>Bold text</b> content here', $result->content);
        self::assertSame('script-alert-xss-script-yeni-konu-7', $result->slug);
        self::assertSame(2, $result->category_id);
        self::assertSame(3, $result->prefix_id);
        self::assertTrue((bool)$result->is_locked);
        self::assertTrue((bool)$result->is_pinned);

        $updatedPost = $this->store->find(\App\Domain\Entities\Post::class, 70);
        self::assertInstanceOf(\App\Domain\Entities\Post::class, $updatedPost);
        self::assertSame('<b>Bold text</b> content here', $updatedPost->content);

        $messages = $this->store->findAll(OutboxMessage::class);
        self::assertCount(1, $messages);
        self::assertSame('App\Domain\Events\ThreadUpdatedEvent', $messages[0]->event_name);
        self::assertStringContainsString('"threadId":7', $messages[0]->payload);
        self::assertStringContainsString('"updatedBy":15', $messages[0]->payload);
    }
}
