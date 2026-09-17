<?php

declare(strict_types=1);

namespace Tests\Performance;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Post;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Modules\Discovery\Infrastructure\Persistence\DatabaseSearchQueryPort;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

final class CountingBenchmarkStatement extends PDOStatement
{
    public function execute(?array $params = null): bool
    {
        RealFlowBenchmarkTest::$executedQueryCount++;
        RealFlowBenchmarkTest::$executedQueries[] = $this->queryString ?? 'prepared';
        return parent::execute($params);
    }
}

final class RealFlowBenchmarkTest extends TestCase
{
    public static int $executedQueryCount = 0;
    public static array $executedQueries = [];

    private PDO $pdo;
    private Connection $connection;
    private EntityManager $em;
    private Container $container;

    protected function setUp(): void
    {
        self::$executedQueryCount = 0;
        self::$executedQueries = [];

        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, [CountingBenchmarkStatement::class]);

        $this->connection = new Connection($this->pdo);
        (new MigrationRunner($this->connection))->runUp();

        $seeder = new \App\Console\Commands\BenchmarkSeedCommand($this->connection);
        $seeder->execute(['--scale=light', '--tenants=2', '--silent']);

        $this->em = new EntityManager($this->connection);
        $this->container = new Container();
        $this->container->instance(Connection::class, $this->connection);
        $this->container->instance(EntityManager::class, $this->em);
        Container::setInstance($this->container);

        self::$executedQueryCount = 0;
        self::$executedQueries = [];
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
    }

    public function testHomeThreadListFlowExecutesBoundedQueries(): void
    {
        self::$executedQueryCount = 0;
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $userRepo = new EntityManagerUserRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $catRepo = new EntityManagerCategoryRepository($this->em);
        $translator = new Translator('tr');

        $threads = $threadRepo->findBy(['is_private' => 0], ['id' => 'DESC'], 20, 0);
        $threadViews = \App\Services\ThreadListEnricher::enrich(
            $threads,
            $translator,
            $userRepo,
            null,
            $postRepo,
            $catRepo
        );

        self::assertCount(20, $threadViews);
        self::assertLessThanOrEqual(7, self::$executedQueryCount);

        self::$executedQueryCount = 0;
        $largerThreads = $threadRepo->findBy(['is_private' => 0], ['id' => 'DESC'], 50, 0);
        $largerViews = \App\Services\ThreadListEnricher::enrich(
            $largerThreads,
            $translator,
            $userRepo,
            null,
            $postRepo,
            $catRepo
        );

        self::assertCount(50, $largerViews);
        self::assertLessThanOrEqual(7, self::$executedQueryCount);
    }

    public function testCategoryFilteredThreadListFlowExecutesBoundedQueries(): void
    {
        self::$executedQueryCount = 0;
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $userRepo = new EntityManagerUserRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $catRepo = new EntityManagerCategoryRepository($this->em);
        $translator = new Translator('tr');

        $sampleThread = $threadRepo->findBy([], ['id' => 'ASC'], 1)[0] ?? null;
        $targetCatId = $sampleThread !== null ? (int)$sampleThread->category_id : 1;

        $threads = $threadRepo->findBy(['category_id' => $targetCatId, 'is_private' => 0], ['id' => 'DESC'], 20, 0);
        $threadViews = \App\Services\ThreadListEnricher::enrich(
            $threads,
            $translator,
            $userRepo,
            null,
            $postRepo,
            $catRepo
        );

        self::assertNotEmpty($threadViews);
        self::assertLessThanOrEqual(7, self::$executedQueryCount);
    }

    public function testNotificationListAndCounterFlowExecutesBoundedQueries(): void
    {
        self::$executedQueryCount = 0;
        $repo = new EntityManagerNotificationRepository($this->em);
        $controller = new NotificationApiController($repo, new Translator('tr'));

        $request = new Psr7Request('GET', route_path('api.v1.get.notifications') . '?limit=20');
        $request = $request->withAttribute('auth_user_id', 1);

        $response = $controller->index($request);
        self::assertSame(200, $response->getStatusCode());

        $counterResponse = $controller->unreadCount($request);
        self::assertSame(200, $counterResponse->getStatusCode());

        self::assertLessThanOrEqual(4, self::$executedQueryCount);
    }

    public function testSearchFlowExecutesBoundedQueries(): void
    {
        self::$executedQueryCount = 0;
        $searchPort = new DatabaseSearchQueryPort($this->connection);

        $results = $searchPort->searchForum('Performans', 1, null, 1, 20);

        self::assertIsArray($results);
        self::assertLessThanOrEqual(4, self::$executedQueryCount);
    }

    public function testReplySubmissionFlowExecutesUnderQueryBudget(): void
    {
        self::$executedQueryCount = 0;
        $postRepo = new EntityManagerPostRepository($this->em);

        $post = new Post();
        $post->thread_id = 1;
        $post->user_id = 2;
        $post->content = 'Real flow benchmark test reply message content';
        $post->created_at = date('Y-m-d H:i:s');
        $post->updated_at = date('Y-m-d H:i:s');

        $postRepo->save($post);

        self::assertNotNull($post->id);
        self::assertLessThanOrEqual(4, self::$executedQueryCount);
    }
}
