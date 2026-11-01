<?php

declare(strict_types=1);

namespace Tests\Unit\Polls;

use App\Application\Admin\Polls\PollCommandService;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Thread;
use App\Exceptions\HttpException;
use App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollOptionRepository;
use App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class PollValidationTest extends TestCase
{
    private FakeEntityStore $store;
    private PollCommandService $service;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
        $polls = new EntityManagerPollRepository($this->store);
        $options = new EntityManagerPollOptionRepository($this->store);
        $threads = new EntityManagerThreadRepository($this->store);

        $this->service = new PollCommandService(
            $polls,
            $options,
            null,
            $threads
        );

        $thread = new Thread();
        $thread->id = 1;
        $thread->user_id = 10;
        $thread->title = 'Test Thread';
        $this->store->save($thread);
    }

    public function testQuestionTooShortThrows422(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $this->service->createPollForThread(1, 10, [
            'question' => 'No',
            'options' => ['Option A', 'Option B'],
        ]);
    }

    public function testQuestionTooLongThrows422(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $this->service->createPollForThread(1, 10, [
            'question' => str_repeat('A', 256),
            'options' => ['Option A', 'Option B'],
        ]);
    }

    public function testFewerThanTwoOptionsThrows422(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $this->service->createPollForThread(1, 10, [
            'question' => 'Valid question?',
            'options' => ['Single Option'],
        ]);
    }

    public function testMoreThanTenOptionsThrows422(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $options = [];
        for ($i = 1; $i <= 11; $i++) {
            $options[] = 'Option ' . $i;
        }

        $this->service->createPollForThread(1, 10, [
            'question' => 'Valid question?',
            'options' => $options,
        ]);
    }

    public function testDuplicateOptionsCaseInsensitiveThrows422(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $this->service->createPollForThread(1, 10, [
            'question' => 'Valid question?',
            'options' => ['Yes', 'yes'],
        ]);
    }

    public function testOptionTextTooLongThrows422(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $this->service->createPollForThread(1, 10, [
            'question' => 'Valid question?',
            'options' => [str_repeat('X', 121), 'Normal option'],
        ]);
    }

    public function testEmptyOptionsAreFilteredOutAndCountValidated(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $this->service->createPollForThread(1, 10, [
            'question' => 'Valid question?',
            'options' => ['Only one non-empty', '   ', ''],
        ]);
    }

    public function testInvalidMaxChoicesExceedingOptionCountThrows422(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $this->service->createPollForThread(1, 10, [
            'question' => 'Valid question?',
            'options' => ['Option A', 'Option B'],
            'is_multiple_choice' => true,
            'max_choices' => 3,
        ]);
    }

    public function testInvalidMaxChoicesLessThanOneThrows422(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $this->service->createPollForThread(1, 10, [
            'question' => 'Valid question?',
            'options' => ['Option A', 'Option B'],
            'is_multiple_choice' => true,
            'max_choices' => 0,
        ]);
    }

    public function testPastExpirationDateThrows422(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $this->service->createPollForThread(1, 10, [
            'question' => 'Valid question?',
            'options' => ['Option A', 'Option B'],
            'expires_at' => '2020-01-01 12:00:00',
        ]);
    }

    public function testValidPollCreationPersistsPollAndOptions(): void
    {
        $poll = $this->service->createPollForThread(1, 10, [
            'question' => 'Which framework do you prefer?',
            'options' => ['Framework A', 'Framework B', 'Framework C'],
            'is_multiple_choice' => true,
            'max_choices' => 2,
            'is_anonymous' => true,
            'allow_revote' => true,
            'results_visibility' => 'after_vote',
        ]);

        self::assertInstanceOf(Poll::class, $poll);
        self::assertSame(1, $poll->thread_id);
        self::assertSame('Which framework do you prefer?', $poll->question);
        self::assertTrue($poll->is_multiple_choice);
        self::assertSame(2, $poll->max_choices);
        self::assertTrue($poll->is_anonymous);
        self::assertTrue($poll->allow_revote);
        self::assertSame('after_vote', $poll->results_visibility);

        $savedOptions = $this->store->findBy(PollOption::class, ['poll_id' => $poll->id]);
        self::assertCount(3, $savedOptions);
        self::assertSame('Framework A', $savedOptions[0]->option_text);
        self::assertSame('Framework B', $savedOptions[1]->option_text);
        self::assertSame('Framework C', $savedOptions[2]->option_text);
    }
}
