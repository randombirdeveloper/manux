<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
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
    }

    public function testPageBuilderRendererRendersDefaultHomeLayout(): void
    {
        $builderEngine = new PageBuilderEngine();
        $layoutManager = new LayoutManager($this->connection);
        $templateEngine = new TemplateEngine();

        $renderer = new PageBuilderRenderer($builderEngine, $layoutManager, $templateEngine);

        // Test rendering without layout wrapper
        $rawContent = $renderer->renderLayout('home', [], null);
        assert(is_string($rawContent), 'Raw layout content should be string');
        assert(str_contains($rawContent, 'class="hero-section"'), 'Rendered layout should include hero section');

        // Test rendering with layout wrapper
        $wrappedContent = $renderer->renderLayout('home', []);
        assert(is_string($wrappedContent), 'Wrapped content should be string');
        assert(str_contains($wrappedContent, '<!DOCTYPE html>'), 'Wrapped content should contain HTML doc type');
    }

    public function testThreadDataProviderFetchesThreads(): void
    {
        $provider = new ThreadDataProvider($this->connection);
        assert($provider->getName() === 'threads', 'Provider name should be threads');

        $threads = $provider->getData(['limit' => 5]);
        assert(is_array($threads), 'Data returned should be array');
        assert(count($threads) > 0, 'Thread data provider should return seeded threads');
        assert(isset($threads[0]->title), 'Thread object should have title property');
    }

    public function testCategoryDataProviderFetchesCategories(): void
    {
        $provider = new CategoryDataProvider($this->connection);
        assert($provider->getName() === 'categories', 'Provider name should be categories');

        $categories = $provider->getData();
        assert(is_array($categories), 'Data returned should be array');
        assert(count($categories) > 0, 'Category data provider should return seeded categories');
        assert(isset($categories[0]->name), 'Category object should have name property');
    }
}
