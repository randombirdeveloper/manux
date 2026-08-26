<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\View\Components\ComponentRegistry;
use App\View\Components\HeroComponent;
use App\View\PageBuilder\LayoutManager;
use App\View\PageBuilder\PageBuilderEngine;

class PageBuilderEngineTest extends TestCase
{
    private Connection $connection;

    public function setUp(): void
    {
        $this->connection = new Connection();
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $registry = ComponentRegistry::getInstance();
        $registry->register(new HeroComponent());
    }

    public function testRenderPageFromLayoutData(): void
    {
        $engine = new PageBuilderEngine();
        $layoutData = [
            'sections' => [
                [
                    'id' => 's1',
                    'settings' => ['background' => 'glass'],
                    'rows' => [
                        [
                            'id' => 'r1',
                            'columns' => [
                                [
                                    'id' => 'c1',
                                    'widgets' => [
                                        [
                                            'id' => 'w1',
                                            'component' => 'hero',
                                            'props' => ['title' => 'Page Builder Test Hero'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $html = $engine->renderPage($layoutData);

        assert(str_contains($html, 'Page Builder Test Hero'));
        assert(str_contains($html, 'builder-section'));
        assert(str_contains($html, 'builder-row'));
        assert(str_contains($html, 'builder-column'));
    }

    public function testLayoutManagerSaveGetAndDelete(): void
    {
        $manager = new LayoutManager($this->connection);
        $defaultLayout = $manager->getDefaultHomeLayout();

        $manager->saveLayout('Forum Home', 'home', $defaultLayout, '/');

        $saved = $manager->getLayoutBySlug('home');
        assert($saved !== null);
        assert($saved['name'] === 'Forum Home');
        assert(isset($saved['layout_data']['sections']));

        $savedId = (int)($saved['id'] ?? 0);
        assert($savedId > 0);

        $revisions = $manager->getRevisions($savedId);
        assert(!empty($revisions));
        assert((int)$revisions[0]['version'] === 1);

        $manager->deleteLayout('home');
        assert($manager->getLayoutBySlug('home') === null);
    }
}
