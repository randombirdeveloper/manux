<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class QaModeCategoryTest extends TestCase
{
    private FakeEntityStore $store;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
    }

    public function testCategoryCanBeConfiguredAsQaMode(): void
    {
        $category = new Category();
        $category->id = 10;
        $category->name = 'Technical Support';
        $category->is_qa_mode = true;
        $this->store->save($category);

        $loaded = $this->store->find(Category::class, 10);
        self::assertInstanceOf(Category::class, $loaded);
        self::assertTrue($loaded->is_qa_mode);
    }

    public function testThreadInQaCategoryDetectsSolvedStatus(): void
    {
        $category = new Category();
        $category->id = 10;
        $category->is_qa_mode = true;
        $this->store->save($category);

        $thread = new Thread();
        $thread->id = 1;
        $thread->category_id = 10;
        $this->store->save($thread);

        $post1 = new Post();
        $post1->id = 101;
        $post1->thread_id = 1;
        $post1->is_solution = false;
        $this->store->save($post1);

        $posts = $this->store->findBy(Post::class, ['thread_id' => 1]);
        $hasSolution = array_reduce($posts, fn (bool $c, Post $p) => $c || $p->is_solution, false);
        self::assertFalse($hasSolution);

        $post2 = new Post();
        $post2->id = 102;
        $post2->thread_id = 1;
        $post2->is_solution = true;
        $this->store->save($post2);

        $postsUpdated = $this->store->findBy(Post::class, ['thread_id' => 1]);
        $hasSolutionUpdated = array_reduce($postsUpdated, fn (bool $c, Post $p) => $c || $p->is_solution, false);
        self::assertTrue($hasSolutionUpdated);
    }
}
