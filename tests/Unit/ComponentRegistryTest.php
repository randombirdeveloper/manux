<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\View\Components\AlertComponent;
use App\View\Components\CardComponent;
use App\View\Components\ComponentRegistry;
use App\View\Components\Forum\CategoryListComponent;
use App\View\Components\Forum\PostComponent;
use App\View\Components\Forum\ThreadListComponent;
use App\View\Components\HeroComponent;

class ComponentRegistryTest extends TestCase
{
    public function testComponentRegistrationAndRetrieval(): void
    {
        $registry = ComponentRegistry::getInstance();
        $registry->clear();

        $hero = new HeroComponent();
        $card = new CardComponent();
        $threadList = new ThreadListComponent();

        $registry->register($hero);
        $registry->register($card);
        $registry->register($threadList);

        $this->assertTrue($registry->get('hero') !== null);
        $this->assertTrue($registry->get('card') !== null);
        $this->assertTrue($registry->get('thread-list') !== null);
        $this->assertTrue($registry->get('non-existent') === null);
    }

    public function testCategoryFiltering(): void
    {
        $registry = ComponentRegistry::getInstance();
        $registry->clear();

        $registry->register(new HeroComponent());
        $registry->register(new CardComponent());
        $registry->register(new ThreadListComponent());
        $registry->register(new CategoryListComponent());

        $contentComponents = $registry->getByCategory('content');
        $forumComponents = $registry->getByCategory('forum');

        $this->assertTrue(count($contentComponents) === 2);
        $this->assertTrue(count($forumComponents) === 2);
    }

    public function testCatalogGeneration(): void
    {
        $registry = ComponentRegistry::getInstance();
        $registry->clear();

        $registry->register(new HeroComponent());
        $registry->register(new AlertComponent());

        $catalog = $registry->getCatalog();
        $this->assertTrue(count($catalog) === 2);
        $this->assertTrue($catalog[0]['name'] === 'hero');
        $this->assertTrue(isset($catalog[0]['default_props']));
        $this->assertTrue(isset($catalog[0]['editable_props']));
    }

    public function testComponentRendering(): void
    {
        $hero = new HeroComponent();
        $html = $hero->render(['title' => 'Custom Hero Title']);

        $this->assertTrue(str_contains($html, 'Custom Hero Title'));
        $this->assertTrue(str_contains($html, 'btn btn--primary'));

        $post = new PostComponent();
        $postHtml = $post->render(['author' => 'Alice', 'content' => '<p>Hello World</p>']);
        $this->assertTrue(str_contains($postHtml, 'Alice'));
        $this->assertTrue(str_contains($postHtml, 'Hello World'));
    }

    public function testThreadListEmptyStateRendersStatusCard(): void
    {
        $threadList = new ThreadListComponent();
        $html = $threadList->render(['presentation' => 'default'], ['threads' => []]);

        $this->assertStringContainsString('status-card', $html);
        $this->assertStringContainsString('status-card--info', $html);
        $this->assertStringContainsString((string)__('components.forum.no_threads'), $html);
    }
}

