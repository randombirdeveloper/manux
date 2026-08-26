<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Bookmark;
use App\Domain\Entities\ThreadSubscription;
use App\Domain\Entities\Vote;
use App\Http\Controllers\Api\V1\BookmarkApiController;
use App\Http\Controllers\Api\V1\SubscriptionApiController;
use App\Http\Controllers\Api\V1\VoteApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;

class VotingAndBookmarkTest extends TestCase
{
    private EntityManager $em;
    private Translator $translator;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();
        $this->translator = new Translator();
    }

    public function testVotingSystem(): void
    {
        $this->setUp();
        $controller = new VoteApiController($this->em, $this->translator);

        // Vote Thread Up
        $req = new Psr7Request('POST', '/api/v1/threads/1/vote', [], json_encode(['user_id' => 1, 'value' => 1]));
        $res = $controller->voteThread($req, 1);
        assert($res->getStatusCode() === 200, 'Vote thread should return 200 OK');

        $vote = $this->em->findOneBy(Vote::class, ['user_id' => 1, 'votable_type' => 'thread', 'votable_id' => 1]);
        assert($vote !== null, 'Vote should be saved');
        assert($vote->value === 1, 'Vote value should be 1');

        // Vote Post Down
        $reqPost = new Psr7Request('POST', '/api/v1/posts/5/vote', [], json_encode(['user_id' => 1, 'value' => -1]));
        $resPost = $controller->votePost($reqPost, 5);
        assert($resPost->getStatusCode() === 200, 'Vote post should return 200 OK');

        $postVote = $this->em->findOneBy(Vote::class, ['user_id' => 1, 'votable_type' => 'post', 'votable_id' => 5]);
        assert($postVote !== null, 'Post vote should be saved');
        assert($postVote->value === -1, 'Post vote value should be -1');
    }

    public function testBookmarkAndSubscriptionToggle(): void
    {
        $this->setUp();
        $bmController = new BookmarkApiController($this->em, $this->translator);
        $subController = new SubscriptionApiController($this->em, $this->translator);

        // Toggle Bookmark ON
        $reqBm1 = new Psr7Request('POST', '/api/v1/threads/1/bookmark', [], json_encode(['user_id' => 1]));
        $resBm1 = $bmController->toggle($reqBm1, 1);
        assert($resBm1->getStatusCode() === 201, 'Bookmark add should return 201 Created');

        $bm = $this->em->findOneBy(Bookmark::class, ['user_id' => 1, 'thread_id' => 1]);
        assert($bm !== null, 'Bookmark entity should exist');

        // Toggle Bookmark OFF
        $resBm2 = $bmController->toggle($reqBm1, 1);
        assert($resBm2->getStatusCode() === 200, 'Bookmark remove should return 200 OK');

        $bmDeleted = $this->em->findOneBy(Bookmark::class, ['user_id' => 1, 'thread_id' => 1]);
        assert($bmDeleted === null, 'Bookmark entity should be deleted');

        // Toggle Subscription ON
        $reqSub = new Psr7Request('POST', '/api/v1/threads/1/subscribe', [], json_encode(['user_id' => 1]));
        $resSub1 = $subController->toggle($reqSub, 1);
        assert($resSub1->getStatusCode() === 201, 'Subscribe should return 201 Created');

        $sub = $this->em->findOneBy(ThreadSubscription::class, ['user_id' => 1, 'thread_id' => 1]);
        assert($sub !== null, 'Subscription entity should exist');
    }
}
