<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

class CountingPdoStatement extends PDOStatement
{
    public function execute(?array $params = null): bool
    {
        CountingPdo::$queryCount++;
        CountingPdo::$queryHistory[] = $this->queryString ?? 'prepared_statement';
        return parent::execute($params);
    }
}

class CountingPdo extends PDO
{
    public static int $queryCount = 0;
    public static array $queryHistory = [];

    public static function resetCounter(): void
    {
        self::$queryCount = 0;
        self::$queryHistory = [];
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        self::$queryCount++;
        self::$queryHistory[] = $query;
        return parent::query($query, ...($fetchMode !== null ? [$fetchMode, ...$fetchModeArgs] : []));
    }

    public function exec(string $statement): int|false
    {
        self::$queryCount++;
        self::$queryHistory[] = $statement;
        return parent::exec($statement);
    }
}

final class PerformanceQueryCountTest extends TestCase
{
    private CountingPdo $pdo;
    private Connection $connection;
    private EntityManager $em;

    protected function setUp(): void
    {
        $this->pdo = new CountingPdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, [CountingPdoStatement::class]);

        $this->connection = new Connection($this->pdo);
        $migrationRunner = new MigrationRunner($this->connection);
        $migrationRunner->runUp();

        $this->em = new EntityManager($this->connection);
        CountingPdo::resetCounter();
    }

    public function testCategoryAndThreadBatchRetrievalHasBoundedQueries(): void
    {
        $catRepo = new EntityManagerCategoryRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);

        $category = new Category();
        $category->name = 'Tech Discussions';
        $category->slug = 'tech-discussions';
        $catRepo->save($category);

        $user = new User();
        $user->username = 'tester';
        $user->email = 'tester@example.com';
        $this->em->save($user);

        for ($i = 1; $i <= 5; $i++) {
            $thread = new Thread();
            $thread->category_id = (int)$category->id;
            $thread->user_id = (int)$user->id;
            $thread->title = "Topic {$i}";
            $thread->slug = "topic-{$i}";
            $threadRepo->save($thread);

            $post = new Post();
            $post->thread_id = (int)$thread->id;
            $post->user_id = (int)$user->id;
            $post->content = "Post content {$i}";
            $postRepo->save($post);
        }

        CountingPdo::resetCounter();

        $categories = $catRepo->findAll();
        $this->assertCount(1, $categories);
        $this->assertLessThanOrEqual(1, CountingPdo::$queryCount);

        CountingPdo::resetCounter();
        $threads = $threadRepo->findByCategory((int)$category->id, 10, 0);
        $this->assertCount(5, $threads);
        $this->assertLessThanOrEqual(1, CountingPdo::$queryCount);

        CountingPdo::resetCounter();
        $latestThreads = $threadRepo->findLatest(10);
        $this->assertCount(5, $latestThreads);
        $this->assertLessThanOrEqual(1, CountingPdo::$queryCount);
    }

    public function testThreadDetailPostBatchHasBoundedAuthorLookup(): void
    {
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);

        $user = new User();
        $user->username = 'perf_author';
        $user->email = 'perf_author@example.com';
        $this->em->save($user);

        $thread = new Thread();
        $thread->category_id = 1;
        $thread->user_id = (int)$user->id;
        $thread->title = 'Performance Thread';
        $thread->slug = 'perf-thread';
        $threadRepo->save($thread);

        for ($i = 1; $i <= 10; $i++) {
            $post = new Post();
            $post->thread_id = (int)$thread->id;
            $post->user_id = (int)$user->id;
            $post->content = "Post message {$i}";
            $postRepo->save($post);
        }

        CountingPdo::resetCounter();

        $posts = $postRepo->findByThread((int)$thread->id, 20, 0);
        $this->assertCount(10, $posts);
        $this->assertLessThanOrEqual(1, CountingPdo::$queryCount);

        $authorIds = array_values(array_unique(array_filter(
            array_map(static fn ($p): int => (int)($p->user_id ?? 0), $posts)
        )));
        $this->assertCount(1, $authorIds);

        CountingPdo::resetCounter();
        $userRepo = new EntityManagerUserRepository($this->em);
        $authors = $userRepo->findBy(['id' => $authorIds]);
        $this->assertCount(1, $authors);
        $this->assertLessThanOrEqual(1, CountingPdo::$queryCount);
    }

    public function testThreadListReplyAndLastPostBatchResolutionHasStrictQueryBounds(): void
    {
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);

        $user1 = new User();
        $user1->username = 'author1';
        $user1->email = 'author1@example.com';
        $this->em->save($user1);

        $user2 = new User();
        $user2->username = 'replier2';
        $user2->email = 'replier2@example.com';
        $this->em->save($user2);

        $threadIds = [];
        for ($i = 1; $i <= 10; $i++) {
            $thread = new Thread();
            $thread->category_id = 1;
            $thread->user_id = (int)$user1->id;
            $thread->title = "Batch Thread {$i}";
            $thread->slug = "batch-thread-{$i}";
            $threadRepo->save($thread);
            $threadIds[] = (int)$thread->id;

            $opPost = new Post();
            $opPost->thread_id = (int)$thread->id;
            $opPost->user_id = (int)$user1->id;
            $opPost->content = "OP {$i}";
            $postRepo->save($opPost);

            $replyPost = new Post();
            $replyPost->thread_id = (int)$thread->id;
            $replyPost->user_id = (int)$user2->id;
            $replyPost->content = "Reply {$i}";
            $postRepo->save($replyPost);
        }

        CountingPdo::resetCounter();
        $replyCounts = $postRepo->getReplyCountsForThreads($threadIds);
        $this->assertCount(10, $replyCounts);
        $this->assertSame(1, CountingPdo::$queryCount);

        CountingPdo::resetCounter();
        $lastPosts = $postRepo->getLastPostsForThreads($threadIds);
        $this->assertCount(10, $lastPosts);
        $this->assertSame(1, CountingPdo::$queryCount);

        foreach ($threadIds as $tid) {
            $this->assertSame(1, $replyCounts[$tid]);
            $this->assertSame('replier2', $lastPosts[$tid]['username']);
            $this->assertSame((int)$user2->id, $lastPosts[$tid]['user_id']);
        }
    }
}
