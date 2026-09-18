<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Experience\Domain\Model\LayoutDocumentV3;
use App\View\PageBuilder\PageBuilderEngine;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\Shell\ForumShellPresets;
use PHPUnit\Framework\TestCase;

final class LayoutDocumentV3NodesToSectionsTest extends TestCase
{
    public function testConvertNodesToSectionsConvertsHierarchyCorrectly(): void
    {
        $nodes = [
            [
                'id' => 'sec-custom',
                'type' => 'container',
                'role' => 'section',
                'props' => ['background' => 'dark', 'full_width' => true],
                'children' => [
                    [
                        'id' => 'row-custom',
                        'type' => 'container',
                        'role' => 'row',
                        'props' => ['gap' => 'lg'],
                        'children' => [
                            [
                                'id' => 'col-left',
                                'type' => 'container',
                                'role' => 'column',
                                'props' => ['span' => 8],
                                'children' => [
                                    ['id' => 'w-1', 'type' => 'component', 'name' => 'announcement', 'props' => ['title' => 'Test Announcement']],
                                ],
                            ],
                            [
                                'id' => 'col-right',
                                'type' => 'container',
                                'role' => 'column',
                                'props' => ['span' => 4],
                                'children' => [
                                    ['id' => 'w-2', 'type' => 'component', 'name' => 'active-members', 'props' => []],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $sections = LayoutDocumentV3::convertNodesToSections($nodes);

        self::assertCount(1, $sections);
        self::assertSame('sec-custom', $sections[0]['id']);
        self::assertSame('dark', $sections[0]['settings']['background']);
        self::assertTrue($sections[0]['settings']['full_width']);

        self::assertCount(1, $sections[0]['rows']);
        self::assertSame('row-custom', $sections[0]['rows'][0]['id']);

        self::assertCount(2, $sections[0]['rows'][0]['columns']);
        self::assertSame('col-left', $sections[0]['rows'][0]['columns'][0]['id']);
        self::assertSame('col-right', $sections[0]['rows'][0]['columns'][1]['id']);

        self::assertCount(1, $sections[0]['rows'][0]['columns'][0]['widgets']);
        self::assertSame('w-1', $sections[0]['rows'][0]['columns'][0]['widgets'][0]['id']);
        self::assertSame('announcement', $sections[0]['rows'][0]['columns'][0]['widgets'][0]['component']);
    }

    public function testConvertNodesToSectionsExtractsNestedSectionsFromPreset(): void
    {
        $preset = ForumShellPresets::getClassicPreset();
        $sections = LayoutDocumentV3::convertNodesToSections($preset->nodes);

        self::assertNotEmpty($sections);
        $sectionIds = array_column($sections, 'id');
        self::assertContains('sec-hero', $sectionIds);
        self::assertContains('sec-main', $sectionIds);
        self::assertContains('sec-forum-stats', $sectionIds);
    }

    public function testPageBuilderEngineWrapsWidgetsWithBuilderWidgetWrapper(): void
    {
        $engine = new PageBuilderEngine();
        $widget = [
            'id' => 'w-unit-announcement',
            'component' => 'announcement',
            'props' => ['title' => 'Hello World'],
        ];

        $html = $engine->renderWidget($widget, ['tenant_id' => 'default']);

        self::assertStringContainsString('class=\'builder-widget-wrapper\'', $html);
        self::assertStringContainsString('data-shell-widget=\'w-unit-announcement\'', $html);
        self::assertStringContainsString('data-component=\'announcement\'', $html);
    }

    public function testPageBuilderRendererRendersNodesStructureCorrectly(): void
    {
        $renderer = new PageBuilderRenderer();
        $nodes = [
            [
                'id' => 'sec-dynamic',
                'type' => 'container',
                'role' => 'section',
                'props' => ['background' => 'transparent'],
                'children' => [
                    [
                        'id' => 'row-dynamic',
                        'type' => 'container',
                        'role' => 'row',
                        'props' => [],
                        'children' => [
                            [
                                'id' => 'col-dynamic',
                                'type' => 'container',
                                'role' => 'column',
                                'props' => ['span' => 12],
                                'children' => [
                                    ['id' => 'w-dynamic-announcement', 'type' => 'component', 'name' => 'announcement', 'props' => []],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $layoutData = [
            'schema_version' => 3,
            'nodes' => $nodes,
        ];

        $html = $renderer->renderLayoutData($layoutData, 'test-page', ['tenant_id' => 'default']);

        self::assertStringContainsString('data-builder-section=\'sec-dynamic\'', $html);
        self::assertStringContainsString('data-shell-container=\'col-dynamic\'', $html);
        self::assertStringContainsString('data-shell-widget=\'w-dynamic-announcement\'', $html);
    }
}
