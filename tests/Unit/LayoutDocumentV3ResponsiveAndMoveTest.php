<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Experience\Domain\Model\LayoutDocumentV3;
use PHPUnit\Framework\TestCase;

class LayoutDocumentV3ResponsiveAndMoveTest extends TestCase
{
    private LayoutDocumentV3 $doc;

    protected function setUp(): void
    {
        parent::setUp();

        $nodes = [
            [
                'id' => 'sec-1',
                'type' => 'container',
                'role' => 'section',
                'props' => ['padding' => 'large'],
                'children' => [
                    [
                        'id' => 'row-1',
                        'type' => 'container',
                        'role' => 'row',
                        'props' => [],
                        'children' => [
                            [
                                'id' => 'col-1',
                                'type' => 'container',
                                'role' => 'column',
                                'props' => ['width' => 'full'],
                                'children' => [
                                    [
                                        'id' => 'w-1',
                                        'type' => 'component',
                                        'name' => 'custom-card',
                                        'props' => ['title' => 'Initial Title', 'variant' => 'default'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'sec-2',
                'type' => 'container',
                'role' => 'section',
                'props' => [],
                'children' => [],
            ],
        ];

        $this->doc = new LayoutDocumentV3(
            scope: LayoutDocumentV3::SCOPE_PAGE_TYPE,
            scopeKey: 'home',
            theme: 'default',
            nodes: $nodes
        );
    }

    public function testIsDescendantOfIdentifiesParentChildChains(): void
    {
        $this->assertTrue($this->doc->isDescendantOf('sec-1', 'sec-1'));
        $this->assertTrue($this->doc->isDescendantOf('row-1', 'sec-1'));
        $this->assertTrue($this->doc->isDescendantOf('col-1', 'sec-1'));
        $this->assertTrue($this->doc->isDescendantOf('w-1', 'sec-1'));
        $this->assertTrue($this->doc->isDescendantOf('w-1', 'col-1'));

        $this->assertFalse($this->doc->isDescendantOf('sec-1', 'row-1'));
        $this->assertFalse($this->doc->isDescendantOf('sec-2', 'sec-1'));
        $this->assertFalse($this->doc->isDescendantOf('non-existent', 'sec-1'));
    }

    public function testMoveNodeRejectsCyclicAndSelfMoves(): void
    {
        $this->assertFalse($this->doc->moveNode('sec-1', 'sec-1', 0));
        $this->assertFalse($this->doc->moveNode('sec-1', 'col-1', 0));
        $this->assertFalse($this->doc->moveNode('sec-1', 'row-1', 0));
    }

    public function testMoveNodeSuccessfullyMovesAcrossContainers(): void
    {
        $this->assertTrue($this->doc->moveNode('w-1', 'sec-2', 0));

        $sec2 = $this->doc->findNode('sec-2');
        $this->assertNotNull($sec2);
        $this->assertCount(1, $sec2['children']);
        $this->assertSame('w-1', $sec2['children'][0]['id']);

        $col1 = $this->doc->findNode('col-1');
        $this->assertNotNull($col1);
        $this->assertEmpty($col1['children']);
    }

    public function testResponsiveOverridesStorageAndResolution(): void
    {
        $this->assertSame(['title' => 'Initial Title', 'variant' => 'default'], $this->doc->getNodePropsForBreakpoint('w-1', 'mobile'));

        $this->doc->setResponsiveOverride('mobile', 'w-1', ['title' => 'Mobile Title', 'hidden' => true]);

        $resolvedMobile = $this->doc->getNodePropsForBreakpoint('w-1', 'mobile');
        $this->assertSame('Mobile Title', $resolvedMobile['title']);
        $this->assertSame('default', $resolvedMobile['variant']);
        $this->assertTrue($resolvedMobile['hidden']);

        $resolvedDesktop = $this->doc->getNodePropsForBreakpoint('w-1', 'desktop');
        $this->assertSame('Initial Title', $resolvedDesktop['title']);
        $this->assertArrayNotHasKey('hidden', $resolvedDesktop);

        $this->doc->removeResponsiveOverride('mobile', 'w-1');
        $revertedMobile = $this->doc->getNodePropsForBreakpoint('w-1', 'mobile');
        $this->assertSame('Initial Title', $revertedMobile['title']);
        $this->assertArrayNotHasKey('hidden', $revertedMobile);
    }
}
