<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\View\DataBinding\CategoryDataProvider;
use App\View\DataBinding\ThreadDataProvider;
use App\View\PageBuilder\LayoutManager;
use App\View\PageBuilder\PageBuilderEngine;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\TemplateEngine;
require_once __DIR__ . '/../../database/seeders/DatabaseSeeder.php';
use Database\Seeders\DatabaseSeeder;

final class PageBuilderAndDataBindingTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    public function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $seeder = new DatabaseSeeder();
        $seeder->run($this->em);

        $category = $this->em->findOneBy(Category::class, ['slug' => 'general-discussion']);
        $thread = new Thread();
        $thread->category_id = (int)$category?->id;
        $thread->user_id = 1;
        $thread->title = 'Page builder fixture';
        $thread->slug = 'page-builder-fixture';
        $thread->content = 'Page builder fixture content';
        $this->em->save($thread);
    }

    public function testPageBuilderRendererRendersDefaultHomeLayout(): void
    {
        $builderEngine = new PageBuilderEngine();
        $layoutManager = new LayoutManager(new \App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository($this->connection));
        $templateEngine = new TemplateEngine();

        $renderer = new PageBuilderRenderer($builderEngine, $layoutManager, $templateEngine);

        $rawContent = $renderer->renderLayout('home', [], null);
        $this->assertTrue(is_string($rawContent), 'Raw layout content should be string');
        $this->assertStringContainsString("class='panel category-section", $rawContent);
        $this->assertStringContainsString("site-statistics-section", $rawContent);

        
        $wrappedContent = $renderer->renderLayout('home', []);
        $this->assertTrue(is_string($wrappedContent), 'Wrapped content should be string');
        $this->assertTrue(str_contains($wrappedContent, '<!DOCTYPE html>'), 'Wrapped content should contain HTML doc type');
    }

    public function testThreadDataProviderFetchesThreads(): void
    {
        $provider = new ThreadDataProvider(new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em));
        $this->assertTrue($provider->getName() === 'threads', 'Provider name should be threads');

        $threads = $provider->getData(['limit' => 5]);
        $this->assertTrue(is_array($threads), 'Data returned should be array');
        $this->assertTrue(count($threads) > 0, 'Thread data provider should return seeded threads');
        $this->assertTrue(isset($threads[0]->title), 'Thread object should have title property');
    }

    public function testCategoryDataProviderFetchesCategories(): void
    {
        $provider = new CategoryDataProvider(new \App\Infrastructure\Persistence\EntityManagerCategoryRepository($this->em));
        $this->assertTrue($provider->getName() === 'categories', 'Provider name should be categories');

        $categories = $provider->getData();
        $this->assertTrue(is_array($categories), 'Data returned should be array');
        $this->assertTrue(count($categories) > 0, 'Category data provider should return seeded categories');
        $this->assertTrue(isset($categories[0]->name), 'Category object should have name property');
    }
}
