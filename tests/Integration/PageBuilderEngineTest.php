<?php

declare(strict_types=1);

namespace Tests\Integration;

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

        $this->assertTrue(str_contains($html, 'Page Builder Test Hero'));
        $this->assertTrue(str_contains($html, 'builder-section'));
        $this->assertTrue(str_contains($html, 'builder-row'));
        $this->assertTrue(str_contains($html, 'builder-column'));
    }

    public function testLayoutManagerSaveGetAndDelete(): void
    {
        $manager = new LayoutManager(new \App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository($this->connection));
        $defaultLayout = $manager->getDefaultHomeLayout();

        $manager->saveLayout('Forum Home', 'home', $defaultLayout, '/');

        $saved = $manager->getLayoutBySlug('home');
        $this->assertTrue($saved !== null);
        $this->assertTrue($saved['name'] === 'Forum Home');
        $this->assertTrue(isset($saved['layout_data']['sections']));

        $savedId = (int)($saved['id'] ?? 0);
        $this->assertTrue($savedId > 0);

        $revisions = $manager->getRevisions($savedId);
        $this->assertTrue(!empty($revisions));
        $this->assertTrue((int)$revisions[0]['version'] === 1);

        $manager->deleteLayout('home');
        $this->assertTrue($manager->getLayoutBySlug('home') === null);
    }
}
