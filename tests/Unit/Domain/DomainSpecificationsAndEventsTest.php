<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Events\PostCreatedEvent;
use App\Domain\Events\SolutionAcceptedEvent;
use App\Domain\Events\ThreadDeletedEvent;
use App\Domain\Events\ThreadLockedEvent;
use App\Domain\Events\ThreadUpdatedEvent;
use App\Domain\Events\UserBannedEvent;
use App\Domain\Events\UserRegisteredEvent;
use App\Domain\Events\VoteReceivedEvent;
use App\Domain\Specifications\ActiveThreadSpecification;
use App\Domain\Specifications\AndSpecification;
use App\Domain\Specifications\NotSpecification;
use App\Domain\Specifications\OrSpecification;
use App\Domain\Specifications\SpamPostSpecification;
use PHPUnit\Framework\TestCase;

final class DomainSpecificationsAndEventsTest extends TestCase
{
    public function testNotSpecificationInvertsInnerSpecification(): void
    {
        $activeSpec = new ActiveThreadSpecification();
        $inactiveSpec = new NotSpecification($activeSpec);

        $activeThread = new Thread();
        $activeThread->is_locked = false;
        $activeThread->deleted_at = null;

        $lockedThread = new Thread();
        $lockedThread->is_locked = true;
        $lockedThread->deleted_at = null;

        self::assertTrue($activeSpec->isSatisfiedBy($activeThread));
        self::assertFalse($inactiveSpec->isSatisfiedBy($activeThread));

        self::assertFalse($activeSpec->isSatisfiedBy($lockedThread));
        self::assertTrue($inactiveSpec->isSatisfiedBy($lockedThread));
    }

    public function testOrSpecificationCombinesMultipleSpecifications(): void
    {
        $spamSpec = new SpamPostSpecification(1);
        $activeThreadSpec = new ActiveThreadSpecification();

        $orSpec = new OrSpecification($spamSpec, $activeThreadSpec);

        $spamPost = new Post();
        $spamPost->content = 'Visit https://spam1.com and https://spam2.com now!';

        $cleanPost = new Post();
        $cleanPost->content = 'Hello community, this is a clean post.';

        self::assertTrue($orSpec->isSatisfiedBy($spamPost));
        self::assertFalse($orSpec->isSatisfiedBy($cleanPost));

        $activeThread = new Thread();
        $activeThread->is_locked = false;
        $activeThread->deleted_at = null;
        self::assertTrue($orSpec->isSatisfiedBy($activeThread));
    }

    public function testAndOrNotChainedComposition(): void
    {
        $activeSpec = new ActiveThreadSpecification();
        $notLockedSpec = new NotSpecification(new class () extends \App\Domain\Specifications\AbstractSpecification {
            public function isSatisfiedBy(object $candidate): bool
            {
                return (bool)($candidate->is_locked ?? false);
            }
        });

        $composed = new AndSpecification($activeSpec, $notLockedSpec);

        $thread = new Thread();
        $thread->is_locked = false;
        $thread->deleted_at = null;

        self::assertTrue($composed->isSatisfiedBy($thread));

        $thread->is_locked = true;
        self::assertFalse($composed->isSatisfiedBy($thread));
    }

    public function testDomainEventsPayloadsAndStructure(): void
    {
        $updated = new ThreadUpdatedEvent(10, 5);
        self::assertSame(10, $updated->threadId);
        self::assertSame(5, $updated->updatedBy);
        self::assertSame('thread.updated', $updated->getEventName());
        self::assertInstanceOf(\DateTimeImmutable::class, $updated->getOccurredOn());

        $deleted = new ThreadDeletedEvent(12, 7);
        self::assertSame(12, $deleted->threadId);
        self::assertSame(7, $deleted->deletedBy);

        $locked = new ThreadLockedEvent(15, 3);
        self::assertSame(15, $locked->threadId);
        self::assertSame(3, $locked->lockedBy);

        $solution = new SolutionAcceptedEvent(20, 101, 4, 9);
        self::assertSame(20, $solution->threadId);
        self::assertSame(101, $solution->postId);
        self::assertSame(4, $solution->acceptedBy);
        self::assertSame(9, $solution->answerAuthorId);

        $registered = new UserRegisteredEvent(33, 'johndoe', 'john@example.com');
        self::assertSame(33, $registered->userId);
        self::assertSame('johndoe', $registered->username);
        self::assertSame('john@example.com', $registered->email);

        $banned = new UserBannedEvent(44, 1, 'Spam behavior');
        self::assertSame(44, $banned->userId);
        self::assertSame(1, $banned->bannedBy);
        self::assertSame('Spam behavior', $banned->reason);

        $vote = new VoteReceivedEvent(50, 'post', 10, 5, 1);
        self::assertSame(50, $vote->voterId);
        self::assertSame('post', $vote->targetType);
        self::assertSame(10, $vote->targetId);
        self::assertSame(5, $vote->targetUserId);
        self::assertSame(1, $vote->value);

        $postCreated = new PostCreatedEvent(88, 5, 2, 'Content');
        self::assertSame(88, $postCreated->postId);
        self::assertSame(5, $postCreated->threadId);
        self::assertSame(2, $postCreated->userId);
    }
}
