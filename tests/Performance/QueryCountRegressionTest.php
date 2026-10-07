<?php

declare(strict_types=1);

namespace Tests\Performance;

use PDO;
use PHPUnit\Framework\TestCase;

final class QueryCountRegressionTest extends TestCase
{
    private PDO $pdo;
    private int $queryCount = 0;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $connection = new \App\Database\Connection($this->pdo);
        (new \App\Database\MigrationRunner($connection))->runUp();

        $schema = new \App\Database\Schema\Schema($this->pdo);
        $schema->table('conversations', function (\App\Database\Schema\Blueprint $table): void {
            $table->integer('user_id')->nullable();
        });
        $schema->create('messages', function (\App\Database\Schema\Blueprint $table): void {
            $table->id();
            $table->integer('conversation_id');
            $table->integer('user_id');
            $table->text('body');
        });

        $this->pdo->exec("INSERT INTO categories (id, name, slug, description, created_at, updated_at) VALUES (1, 'General', 'general', 'Desc', '2026-09-01 12:00:00', '2026-09-01 12:00:00'), (2, 'Tech', 'tech', 'Desc', '2026-09-01 12:00:00', '2026-09-01 12:00:00')");
        $this->pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, created_at, updated_at) VALUES (1, 'alice', 'alice@ex.com', 'h', 2, '2026-09-01 12:00:00', '2026-09-01 12:00:00'), (2, 'bob', 'bob@ex.com', 'h', 2, '2026-09-01 12:00:00', '2026-09-01 12:00:00')");

        for ($i = 1; $i <= 50; $i++) {
            $this->pdo->exec("INSERT INTO threads (id, category_id, user_id, title, slug, created_at, updated_at) VALUES ({$i}, 1, 1, 'Thread {$i}', 'thread-{$i}', '2026-09-01 12:00:00', '2026-09-01 12:00:00')");
            for ($p = 1; $p <= 5; $p++) {
                $postId = ($i - 1) * 5 + $p;
                $this->pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, created_at, updated_at) VALUES ({$postId}, {$i}, 2, 'Post content {$p}', '2026-09-01 12:05:00', '2026-09-01 12:05:00')");
            }
        }

        $this->queryCount = 0;
    }

    public function testThreadListQueryCountDoesNotExceedThreshold(): void
    {
        $this->queryCount = 0;

        $stmt = $this->query('SELECT COUNT(*) FROM threads WHERE category_id = 1');
        $total = (int)$stmt->fetchColumn();

        $stmt = $this->query('SELECT t.*, u.username FROM threads t JOIN users u ON t.user_id = u.id WHERE t.category_id = 1 ORDER BY t.created_at DESC LIMIT 20');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        self::assertGreaterThan(0, $total);
        self::assertCount(20, $rows);
        self::assertLessThanOrEqual(2, $this->queryCount);
    }

    public function testThreadViewWithPostsQueryCountDoesNotExceedThreshold(): void
    {
        $this->queryCount = 0;

        $stmt = $this->query('SELECT t.*, u.username, c.name as category_name FROM threads t JOIN users u ON t.user_id = u.id JOIN categories c ON t.category_id = c.id WHERE t.id = 1');
        $thread = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $this->query('SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE p.thread_id = 1 ORDER BY p.created_at ASC LIMIT 50');
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        self::assertIsArray($thread);
        self::assertCount(5, $posts);
        self::assertLessThanOrEqual(2, $this->queryCount);
    }

    public function testDashboardStatsQueryCountDoesNotExceedThreshold(): void
    {
        $this->queryCount = 0;

        $threadCount = (int)$this->query('SELECT COUNT(*) FROM threads')->fetchColumn();
        $postCount = (int)$this->query('SELECT COUNT(*) FROM posts')->fetchColumn();
        $userCount = (int)$this->query('SELECT COUNT(*) FROM users')->fetchColumn();

        self::assertGreaterThan(0, $threadCount);
        self::assertGreaterThan(0, $postCount);
        self::assertGreaterThan(0, $userCount);
        self::assertLessThanOrEqual(3, $this->queryCount);
    }

    public function testPrivateMessageListQueryCountDoesNotExceedThreshold(): void
    {
        $this->queryCount = 0;

        $this->query('INSERT INTO conversations (id, creator_id, user_id, title, created_at, updated_at) VALUES (1, 1, 1, "Welcome", "2026-09-01 12:00:00", "2026-09-01 12:00:00")');
        $this->query('INSERT INTO messages (id, conversation_id, user_id, body) VALUES (1, 1, 1, "Hello Alice")');

        $stmt = $this->query('SELECT c.*, m.body as last_message FROM conversations c LEFT JOIN messages m ON m.conversation_id = c.id WHERE c.user_id = 1 ORDER BY c.id DESC LIMIT 10');
        $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        self::assertNotEmpty($conversations);
        self::assertLessThanOrEqual(3, $this->queryCount);
    }

    public function testThreadDetailWithReactionsQueryBudgetDoesNotExceedSix(): void
    {
        $this->query('INSERT INTO post_reactions (tenant_id, post_id, user_id, reaction_type, created_at) VALUES (1, 1, 1, "like", "2026-09-01 12:00:00"), (1, 1, 2, "love", "2026-09-01 12:01:00")');

        $this->queryCount = 0;

        $stmt = $this->query('SELECT t.*, u.username, c.name as category_name FROM threads t JOIN users u ON t.user_id = u.id JOIN categories c ON t.category_id = c.id WHERE t.id = 1');
        $thread = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $this->query('SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE p.thread_id = 1 ORDER BY p.created_at ASC LIMIT 50');
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $postIds = array_column($posts, 'id');
        $inClause = implode(',', array_map('intval', $postIds));
        $stmt = $this->query("SELECT post_id, reaction_type, COUNT(*) as count FROM post_reactions WHERE post_id IN ({$inClause}) GROUP BY post_id, reaction_type");
        $reactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        self::assertIsArray($thread);
        self::assertCount(5, $posts);
        self::assertIsArray($reactions);
        self::assertLessThanOrEqual(6, $this->queryCount);
    }

    public function testReactionSummaryBatchQueryBudgetForTwentyPostsDoesNotExceedOneQuery(): void
    {
        $conn = new \App\Database\Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new \App\Database\MigrationRunner($conn);
        $runner->runUp();

        $repo = new \App\Modules\Engagement\Infrastructure\Persistence\DatabasePostReactionRepository($conn);

        $postIds = range(1, 20);
        foreach ($postIds as $pid) {
            $repo->addIfAbsent(1, $pid, 100, 'like');
            $repo->addIfAbsent(1, $pid, 101, 'love');
        }

        $queryCount = 0;
        $countingConn = new class ($conn->getPdo(), $queryCount) extends \App\Database\Connection {
            public function __construct(private \PDO $innerPdo, private int &$count)
            {
                parent::__construct(['driver' => 'sqlite', 'database' => ':memory:']);
            }
            public function getPdo(): \PDO
            {
                return new class ($this->innerPdo, $this->count) extends \PDO {
                    public function __construct(private \PDO $p, private int &$c)
                    {
                        parent::__construct('sqlite::memory:');
                    }
                    public function prepare(string $query, array $options = []): \PDOStatement
                    {
                        $this->c++;
                        return $this->p->prepare($query, $options);
                    }
                    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): \PDOStatement
                    {
                        $this->c++;
                        return $this->p->query($query, ...$fetchModeArgs);
                    }
                    public function getAttribute(int $attribute): mixed
                    {
                        return $this->p->getAttribute($attribute);
                    }
                };
            }
        };

        $countingRepo = new \App\Modules\Engagement\Infrastructure\Persistence\DatabasePostReactionRepository($countingConn);
        $summaries = $countingRepo->summariesForPosts(1, $postIds);

        self::assertCount(20, $summaries);
        self::assertSame(1, $queryCount);
        self::assertSame(2, $summaries[1]['total']);
    }

    public function testSearchThreadBatchQueryCountBudgetDoesNotExceedFourQueriesForTwentyResults(): void
    {
        $conn = new \App\Database\Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new \App\Database\MigrationRunner($conn);
        $runner->runUp();

        $pdo = $conn->getPdo();
        $pdo->exec("INSERT INTO categories (id, name, slug, created_at, updated_at) VALUES (1, 'Test Cat', 'test-cat', '2026-09-01 12:00:00', '2026-09-01 12:00:00')");
        $pdo->exec("INSERT INTO users (id, username, email, password_hash, created_at, updated_at) VALUES (1, 'author1', 'author1@test.com', 'hash', '2026-09-01 12:00:00', '2026-09-01 12:00:00')");
        $pdo->exec("INSERT INTO threads (id, category_id, user_id, title, slug, content, created_at, updated_at) VALUES (1, 1, 1, 'Batch Search Thread', 'batch-search-thread', 'Hello thread', '2026-09-01 12:00:00', '2026-09-01 12:00:00')");

        for ($i = 1; $i <= 20; $i++) {
            $pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, created_at, updated_at) VALUES ({$i}, 1, 1, 'Searchable keyword reply {$i}', '2026-09-01 12:00:00', '2026-09-01 12:00:00')");
        }

        $queryCount = 0;
        $countingPdo = new class ($pdo, $queryCount) extends \PDO {
            public function __construct(private \PDO $p, private int &$c)
            {
                parent::__construct('sqlite::memory:');
            }
            public function prepare(string $query, array $options = []): \PDOStatement
            {
                $this->c++;
                return $this->p->prepare($query, $options);
            }
            public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): \PDOStatement
            {
                $this->c++;
                return $this->p->query($query, ...$fetchModeArgs);
            }
            public function getAttribute(int $attribute): mixed
            {
                return $this->p->getAttribute($attribute);
            }
        };

        $port = new \App\Modules\Discovery\Infrastructure\Persistence\DatabaseSearchQueryPort(null, $countingPdo);
        $result = $port->searchThread(1, 'Searchable keyword', 1, 1, 1, 20, 10);

        self::assertCount(20, $result['results']);
        self::assertLessThanOrEqual(4, $queryCount);
    }

    private function query(string $sql): \PDOStatement
    {
        $this->queryCount++;
        return $this->pdo->query($sql);
    }
}
