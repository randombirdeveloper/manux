<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\BlogPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;
use App\Plugins\BlogPlugin\BlogPluginServiceProvider;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogSearchScope;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration;
use PHPUnit\Framework\TestCase;

final class BlogSearchAndFilterTest extends TestCase
{
    private BlogPostRepositoryInterface $postRepo;
    private BlogPostService $postService;
    private BlogCategoryService $catService;
    private BlogTagService $tagService;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $provider = new BlogPluginServiceProvider();
        $provider->register($container);

        $conn = app(Connection::class);
        $migration = new CreateBlogTablesMigration();
        $migration->up($conn->getPdo());

        $this->postRepo = app(BlogPostRepositoryInterface::class);
        $this->postService = app(BlogPostService::class);
        $this->catService = app(BlogCategoryService::class);
        $this->tagService = app(BlogTagService::class);
    }

    public function testSearchScopesAndCombinedFilters(): void
    {
        $categoryPhp = $this->catService->createCategory(['name' => 'PHP Modern', 'color' => '#8892bf']);
        $categoryGo = $this->catService->createCategory(['name' => 'Go Backend', 'color' => '#00add8']);

        $tagsPhp = $this->tagService->parseAndSync('architecture, framework');
        $tagIdsPhp = array_map(fn ($t) => $t->getId(), $tagsPhp);

        $tagsGo = $this->tagService->parseAndSync('concurrency, microservices');
        $tagIdsGo = array_map(fn ($t) => $t->getId(), $tagsGo);

        $post1 = $this->postService->createPost([
            'title' => 'Mastering PHP Generics and Typing',
            'excerpt' => 'Deep dive into static analysis in PHP.',
            'content' => 'Static analysis tools like PHPStan provide type safety.',
            'category_ids' => [$categoryPhp->getId()],
            'tag_ids' => $tagIdsPhp,
        ], 1);
        $rev1 = $this->postService->submitForReview((int)$post1->getId());
        $this->postService->publishRevision((int)$post1->getId(), (int)$rev1->getId(), 1);

        $post2 = $this->postService->createPost([
            'title' => 'Building Fast Services in Go',
            'excerpt' => 'Goroutines and channels explained.',
            'content' => 'Learn how Go concurrency simplifies network servers.',
            'category_ids' => [$categoryGo->getId()],
            'tag_ids' => $tagIdsGo,
        ], 1);
        $rev2 = $this->postService->submitForReview((int)$post2->getId());
        $this->postService->publishRevision((int)$post2->getId(), (int)$rev2->getId(), 1);

        $draftPost = $this->postService->createPost([
            'title' => 'Top Secret Unreleased Article',
            'excerpt' => 'This is a draft that should never be searched.',
            'content' => 'Classified draft content with keywords Generics PHP.',
            'category_ids' => [$categoryPhp->getId()],
            'tag_ids' => $tagIdsPhp,
        ], 1);

        $resultsTitle = $this->postRepo->paginate('default', 1, 10, [
            'status' => 'published',
            'search' => 'Generics',
            'scope' => BlogSearchScope::TITLE->value,
        ]);
        $countTitle = $this->postRepo->count('default', [
            'status' => 'published',
            'search' => 'Generics',
            'scope' => BlogSearchScope::TITLE->value,
        ]);
        $this->assertCount(1, $resultsTitle);
        $this->assertSame(1, $countTitle);
        $this->assertSame('Mastering PHP Generics and Typing', $resultsTitle[0]->getTitle());

        $resultsContent = $this->postRepo->paginate('default', 1, 10, [
            'status' => 'published',
            'search' => 'PHPStan',
            'scope' => BlogSearchScope::CONTENT->value,
        ]);
        $this->assertCount(1, $resultsContent);

        $resultsTag = $this->postRepo->paginate('default', 1, 10, [
            'status' => 'published',
            'search' => 'concurrency',
            'scope' => BlogSearchScope::TAG->value,
        ]);
        $this->assertCount(1, $resultsTag);
        $this->assertSame('Building Fast Services in Go', $resultsTag[0]->getTitle());

        $resultsDraftLeak = $this->postRepo->paginate('default', 1, 10, [
            'status' => 'published',
            'search' => 'Top Secret',
            'scope' => BlogSearchScope::GENERAL->value,
        ]);
        $this->assertEmpty($resultsDraftLeak);

        $resultsCombined = $this->postRepo->paginate('default', 1, 10, [
            'status' => 'published',
            'category_id' => $categoryPhp->getId(),
            'tag_id' => $tagsPhp[0]->getId(),
            'order_by' => 'title_asc',
        ]);
        $this->assertCount(1, $resultsCombined);
        $this->assertSame('Mastering PHP Generics and Typing', $resultsCombined[0]->getTitle());

        $resultsEmptyCombined = $this->postRepo->paginate('default', 1, 10, [
            'status' => 'published',
            'category_id' => $categoryGo->getId(),
            'tag_id' => $tagsPhp[0]->getId(),
        ]);
        $this->assertEmpty($resultsEmptyCombined);
        $this->assertSame(0, $this->postRepo->count('default', [
            'status' => 'published',
            'category_id' => $categoryGo->getId(),
            'tag_id' => $tagsPhp[0]->getId(),
        ]));
    }
}
