<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cqrs\Commands\RateThreadCommand;
use App\Cqrs\Commands\RateThreadHandler;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Exceptions\ValidationException;
use App\Http\Controllers\Api\V1\ThreadRatingApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerThreadRatingRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use PHPUnit\Framework\TestCase;

final class ThreadRatingBayesianTest extends TestCase
{
    private EntityManager $em;
    private EntityManagerThreadRepository $threadRepo;
    private EntityManagerThreadRatingRepository $ratingRepo;
    private RateThreadHandler $handler;
    private ThreadRatingApiController $controller;
    private User $user1;
    private User $user2;
    private Thread $thread;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $this->threadRepo = new EntityManagerThreadRepository($this->em);
        $this->ratingRepo = new EntityManagerThreadRatingRepository($this->em);
        $this->handler = new RateThreadHandler($this->threadRepo, $this->ratingRepo);
        $this->controller = new ThreadRatingApiController($this->handler, $this->threadRepo, $this->ratingRepo, new Translator());

        $this->user1 = new User(['username' => 'rater_1', 'email' => 'rater1@example.com', 'password_hash' => 'hash']);
        $this->em->save($this->user1);

        $this->user2 = new User(['username' => 'rater_2', 'email' => 'rater2@example.com', 'password_hash' => 'hash']);
        $this->em->save($this->user2);

        $cat = new Category(['name' => 'Reviews', 'slug' => 'reviews']);
        $this->em->save($cat);

        $this->thread = new Thread([
            'category_id' => (int)$cat->id,
            'user_id' => (int)$this->user1->id,
            'title' => 'Top Anime Review',
            'slug' => 'top-anime-review',
        ]);
        $this->threadRepo->save($this->thread);
    }

    public function testRateThreadCalculatesBayesianRating(): void
    {
        $command1 = new RateThreadCommand((int)$this->thread->id, (int)$this->user1->id, 5);
        $result1 = $this->handler->handle($command1);

        $this->assertSame(1, $result1['rating_count']);
        $this->assertSame(5, $result1['rating_sum']);
        $this->assertSame(3.33, $result1['bayesian_rating']);

        $command2 = new RateThreadCommand((int)$this->thread->id, (int)$this->user2->id, 5);
        $result2 = $this->handler->handle($command2);

        $this->assertSame(2, $result2['rating_count']);
        $this->assertSame(10, $result2['rating_sum']);
        $this->assertSame(3.57, $result2['bayesian_rating']);
    }

    public function testChangingUserRatingUpdatesSumCorrectly(): void
    {
        $this->handler->handle(new RateThreadCommand((int)$this->thread->id, (int)$this->user1->id, 5));
        $resultUpdated = $this->handler->handle(new RateThreadCommand((int)$this->thread->id, (int)$this->user1->id, 2));

        $this->assertSame(1, $resultUpdated['rating_count']);
        $this->assertSame(2, $resultUpdated['rating_sum']);
        $this->assertSame(2.83, $resultUpdated['bayesian_rating']);
    }

    public function testInvalidRatingOutOfRangeThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);
        $this->handler->handle(new RateThreadCommand((int)$this->thread->id, (int)$this->user1->id, 6));
    }

    public function testThreadRatingApiControllerEndpoints(): void
    {
        $reqPost = (new Psr7Request('POST', "/api/v1/threads/{$this->thread->id}/ratings", [], json_encode(['rating' => 4])))
            ->withAttribute('auth_user_id', (int)$this->user1->id);

        $respPost = $this->controller->rate($reqPost, (int)$this->thread->id);
        $this->assertSame(200, $respPost->getStatusCode());

        $reqGet = (new Psr7Request('GET', "/api/v1/threads/{$this->thread->id}/ratings"))
            ->withAttribute('auth_user_id', (int)$this->user1->id);

        $respGet = $this->controller->getRatings($reqGet, (int)$this->thread->id);
        $this->assertSame(200, $respGet->getStatusCode());

        $data = json_decode((string)$respGet->getBody(), true);
        $this->assertTrue($data['success']);
        $this->assertSame(1, $data['data']['data']['rating_count']);
        $this->assertSame(4, $data['data']['data']['rating_sum']);
        $this->assertSame(4.0, (float)$data['data']['data']['average_rating']);
        $this->assertSame(4, $data['data']['data']['my_rating']);
    }
}
