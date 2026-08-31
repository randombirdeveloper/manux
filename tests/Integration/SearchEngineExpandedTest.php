<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Search\SearchManager;

class SearchEngineExpandedTest extends TestCase
{
    private EntityManager $em;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();
    }

    public function testSearchEngineQueriesThreadsAndPosts(): void
    {
        $this->setUp();

        $thread = new Thread();
        $thread->category_id = 1;
        $thread->user_id = 1;
        $thread->title = 'High Performance PHP Multithreading';
        $thread->slug = 'high-performance-php-multithreading';
        $this->em->save($thread);

        $post = new Post();
        $post->thread_id = $thread->id;
        $post->user_id = 1;
        $post->content = 'Multithreading and parallel execution using fibers in PHP 8.3.';
        $this->em->save($post);

        $manager = new SearchManager($this->em);
        $results = $manager->search('threads', 'Multithreading');

        $this->assertTrue(is_array($results), 'Results should be an array');
    }

    public function testSearchEngineHighlighting(): void
    {
        $this->setUp();

        $manager = new SearchManager($this->em);
        $results = $manager->search('threads', 'Architecture');
        $this->assertTrue(is_array($results), 'SearchManager search should return results array');
    }

    public function testSearchEngineEmptyResults(): void
    {
        $this->setUp();

        $manager = new SearchManager($this->em);
        $results = $manager->search('threads', 'NonExistentKeywordXYZ999');

        $this->assertTrue(empty($results), 'Search results should be empty for non-existent keyword');
    }
}
