<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Admin\Polls\PollCommandService;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Thread;
use App\Domain\Entities\Vote;
use App\Exceptions\HttpException;
use App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollOptionRepository;
use App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerVoteRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class PollLifecycleIntegrationTest extends TestCase
{
    private FakeEntityStore $store;
    private PollCommandService $service;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
        $polls = new EntityManagerPollRepository($this->store);
        $options = new EntityManagerPollOptionRepository($this->store);
        $votes = new EntityManagerVoteRepository($this->store);
        $threads = new EntityManagerThreadRepository($this->store);

        $this->service = new PollCommandService(
            polls: $polls,
            options: $options,
            votes: $votes,
            threads: $threads
        );

        $thread = new Thread();
        $thread->id = 50;
        $thread->user_id = 100;
        $thread->title = 'Integration Thread';
        $this->store->save($thread);
    }

    public function testFullThreadPollLifecycle(): void
    {
        $createdPoll = $this->service->createPollForThread(50, 100, [
            'question' => 'What is the best architecture?',
            'options' => ['Hexagonal', 'Layered', 'Monolithic'],
            'is_multiple_choice' => true,
            'max_choices' => 2,
            'allow_revote' => true,
            'results_visibility' => 'always',
        ]);

        self::assertInstanceOf(Poll::class, $createdPoll);
        self::assertSame(50, $createdPoll->thread_id);

        $options = $this->store->findBy(PollOption::class, ['poll_id' => $createdPoll->id]);
        self::assertCount(3, $options);
        $opt1 = $options[0];
        $opt2 = $options[1];
        $opt3 = $options[2];

        try {
            $this->service->createPollForThread(50, 100, [
                'question' => 'Another poll?',
                'options' => ['Yes', 'No'],
            ]);
            self::fail('Expected HttpException 409');
        } catch (HttpException $e) {
            self::assertSame(409, $e->getStatusCode());
        }

        try {
            $this->service->updatePollForThread(50, 999, [
                'question' => 'Hacked question?',
            ]);
            self::fail('Expected HttpException 403');
        } catch (HttpException $e) {
            self::assertSame(403, $e->getStatusCode());
        }

        $updatedPoll = $this->service->updatePollForThread(50, 100, [
            'question' => 'What is the best software architecture pattern?',
        ]);
        self::assertSame('What is the best software architecture pattern?', $updatedPoll->question);

        $this->service->castVote((int)$createdPoll->id, 201, [(int)$opt1->id]);
        self::assertSame(1, $opt1->votes_count);

        $this->service->castVote((int)$createdPoll->id, 201, [(int)$opt2->id]);
        self::assertSame(0, $opt1->votes_count);
        self::assertSame(1, $opt2->votes_count);

        $votesForUser = $this->store->findBy(Vote::class, ['user_id' => 201]);
        self::assertCount(1, $votesForUser);
        self::assertSame((int)$opt2->id, $votesForUser[0]->votable_id);

        try {
            $this->service->updatePollForThread(50, 100, [
                'options' => ['New Option 1', 'New Option 2'],
            ]);
            self::fail('Expected HttpException 409');
        } catch (HttpException $e) {
            self::assertSame(409, $e->getStatusCode());
        }

        $closedPoll = $this->service->closePoll(50, 100);
        self::assertTrue($closedPoll->is_closed);

        try {
            $this->service->castVote((int)$createdPoll->id, 202, [(int)$opt3->id]);
            self::fail('Expected HttpException 410');
        } catch (HttpException $e) {
            self::assertSame(410, $e->getStatusCode());
        }

        $reopenedPoll = $this->service->reopenPoll(50, 100);
        self::assertFalse($reopenedPoll->is_closed);

        $this->service->castVote((int)$createdPoll->id, 202, [(int)$opt3->id]);
        self::assertSame(1, $opt3->votes_count);

        try {
            $this->service->deletePollForThread(50, 100, isAdminForce: false);
            self::fail('Expected HttpException 409');
        } catch (HttpException $e) {
            self::assertSame(409, $e->getStatusCode());
        }

        $deleted = $this->service->deletePollForThread(50, 100, isAdminForce: true);
        self::assertTrue($deleted);

        $remainingPoll = $this->store->find(Poll::class, $createdPoll->id);
        self::assertNull($remainingPoll);

        $remainingOptions = $this->store->findBy(PollOption::class, ['poll_id' => $createdPoll->id]);
        self::assertEmpty($remainingOptions);

        $remainingVotes = $this->store->findBy(Vote::class, ['votable_id' => $opt2->id]);
        self::assertEmpty($remainingVotes);
    }

    public function testRevoteBlockedWhenAllowRevoteIsFalse(): void
    {
        $poll = $this->service->createPollForThread(50, 100, [
            'question' => 'Strict one-time vote?',
            'options' => ['Choice A', 'Choice B'],
            'allow_revote' => false,
        ]);

        $options = $this->store->findBy(PollOption::class, ['poll_id' => $poll->id]);
        $optA = $options[0];
        $optB = $options[1];

        $this->service->castVote((int)$poll->id, 301, [(int)$optA->id]);
        self::assertSame(1, $optA->votes_count);

        try {
            $this->service->castVote((int)$poll->id, 301, [(int)$optB->id]);
            self::fail('Expected HttpException 409');
        } catch (HttpException $e) {
            self::assertSame(409, $e->getStatusCode());
        }
    }
}
