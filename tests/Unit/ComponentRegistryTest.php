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

        assert($registry->get('hero') !== null);
        assert($registry->get('card') !== null);
        assert($registry->get('thread-list') !== null);
        assert($registry->get('non-existent') === null);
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

        assert(count($contentComponents) === 2);
        assert(count($forumComponents) === 2);
    }

    public function testCatalogGeneration(): void
    {
        $registry = ComponentRegistry::getInstance();
        $registry->clear();

        $registry->register(new HeroComponent());
        $registry->register(new AlertComponent());

        $catalog = $registry->getCatalog();
        assert(count($catalog) === 2);
        assert($catalog[0]['name'] === 'hero');
        assert(isset($catalog[0]['default_props']));
        assert(isset($catalog[0]['editable_props']));
    }

    public function testComponentRendering(): void
    {
        $hero = new HeroComponent();
        $html = $hero->render(['title' => 'Custom Hero Title']);

        assert(str_contains($html, 'Custom Hero Title'));
        assert(str_contains($html, 'btn btn--primary'));

        $post = new PostComponent();
        $postHtml = $post->render(['author' => 'Alice', 'content' => '<p>Hello World</p>']);
        assert(str_contains($postHtml, 'Alice'));
        assert(str_contains($postHtml, 'Hello World'));
    }
}
