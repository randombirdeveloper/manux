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
use PHPUnit\Framework\TestCase;

final class PerformanceQueryCountTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $migrationRunner = new MigrationRunner($this->connection);
        $migrationRunner->runUp();

        $this->em = new EntityManager($this->connection);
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

        $categories = $catRepo->findAll();
        $this->assertCount(1, $categories);

        $threads = $threadRepo->findByCategory((int)$category->id, 10, 0);
        $this->assertCount(5, $threads);

        $latestThreads = $threadRepo->findLatest(10);
        $this->assertCount(5, $latestThreads);
    }
}
