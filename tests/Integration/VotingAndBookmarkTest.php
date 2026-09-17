<?php

declare(strict_types=1);

namespace Tests\Integration;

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
use App\Infrastructure\Persistence\EntityManagerBookmarkRepository;
use App\Infrastructure\Persistence\EntityManagerSubscriptionRepository;
use App\Infrastructure\Persistence\EntityManagerVoteRepository;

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
        $controller = new VoteApiController(new EntityManagerVoteRepository($this->em), $this->translator);

        
        $req = (new Psr7Request('POST', route_path('api.v1.post.threads.thread_id.vote', ['threadId' => 1]), [], json_encode(['value' => 1])))->withAttribute('auth_user_id', 1);
        $res = $controller->voteThread($req, 1);
        $this->assertTrue($res->getStatusCode() === 200, 'Vote thread should return 200 OK');

        $vote = $this->em->findOneBy(Vote::class, ['user_id' => 1, 'votable_type' => 'thread', 'votable_id' => 1]);
        $this->assertTrue($vote !== null, 'Vote should be saved');
        $this->assertTrue($vote->value === 1, 'Vote value should be 1');

        
        $reqPost = (new Psr7Request('POST', route_path('api.v1.post.posts.post_id.vote', ['postId' => 5]), [], json_encode(['value' => -1])))->withAttribute('auth_user_id', 1);
        $resPost = $controller->votePost($reqPost, 5);
        $this->assertTrue($resPost->getStatusCode() === 200, 'Vote post should return 200 OK');

        $postVote = $this->em->findOneBy(Vote::class, ['user_id' => 1, 'votable_type' => 'post', 'votable_id' => 5]);
        $this->assertTrue($postVote !== null, 'Post vote should be saved');
        $this->assertTrue($postVote->value === -1, 'Post vote value should be -1');
    }

    public function testBookmarkAndSubscriptionToggle(): void
    {
        $this->setUp();
        $bmController = new BookmarkApiController(new EntityManagerBookmarkRepository($this->em), $this->translator);
        $subController = new SubscriptionApiController(new EntityManagerSubscriptionRepository($this->em), $this->translator);

        
        $reqBm1 = (new Psr7Request('POST', route_path('api.v1.post.threads.thread_id.bookmark', ['threadId' => 1])))->withAttribute('auth_user_id', 1);
        $resBm1 = $bmController->toggle($reqBm1, 1);
        $this->assertTrue($resBm1->getStatusCode() === 201, 'Bookmark add should return 201 Created');

        $bm = $this->em->findOneBy(Bookmark::class, ['user_id' => 1, 'thread_id' => 1]);
        $this->assertTrue($bm !== null, 'Bookmark entity should exist');

        
        $resBm2 = $bmController->toggle($reqBm1, 1);
        $this->assertTrue($resBm2->getStatusCode() === 200, 'Bookmark remove should return 200 OK');

        $bmDeleted = $this->em->findOneBy(Bookmark::class, ['user_id' => 1, 'thread_id' => 1]);
        $this->assertTrue($bmDeleted === null, 'Bookmark entity should be deleted');

        
        $reqSub = (new Psr7Request('POST', route_path('api.v1.post.threads.thread_id.subscribe', ['threadId' => 1])))->withAttribute('auth_user_id', 1);
        $resSub1 = $subController->toggle($reqSub, 1);
        $this->assertTrue($resSub1->getStatusCode() === 201, 'Subscribe should return 201 Created');

        $sub = $this->em->findOneBy(ThreadSubscription::class, ['user_id' => 1, 'thread_id' => 1]);
        $this->assertTrue($sub !== null, 'Subscription entity should exist');
    }
}
