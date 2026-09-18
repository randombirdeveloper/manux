<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\PageBuilder\SidebarLayoutAdapter;
use PHPUnit\Framework\TestCase;

final class SidebarLayoutAdapterTest extends TestCase
{
    public function testEmptyLayoutReturnsUnchanged(): void
    {
        $data = ['sections' => []];
        $this->assertSame($data, SidebarLayoutAdapter::adapt($data));
    }

    public function testSingleFullWidthColumnUnchanged(): void
    {
        $data = [
            'sections' => [
                [
                    'id' => 'sec-1',
                    'rows' => [
                        [
                            'id' => 'row-1',
                            'columns' => [
                                [
                                    'id' => 'col-1',
                                    'settings' => ['span' => 12],
                                    'widgets' => [
                                        ['component' => 'thread-list'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $adapted = SidebarLayoutAdapter::adapt($data);
        $this->assertCount(1, $adapted['sections']);
        $this->assertSame(12, $adapted['sections'][0]['rows'][0]['columns'][0]['settings']['span']);
    }

    public function testSidebarColumnExtractedAndMainExpanded(): void
    {
        $data = [
            'sections' => [
                [
                    'id' => 'sec-1',
                    'rows' => [
                        [
                            'id' => 'row-1',
                            'columns' => [
                                [
                                    'id' => 'col-main',
                                    'settings' => ['span' => 8],
                                    'widgets' => [
                                        ['component' => 'thread-list'],
                                    ],
                                ],
                                [
                                    'id' => 'col-sidebar',
                                    'settings' => ['span' => 4],
                                    'widgets' => [
                                        ['component' => 'online-users'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $adapted = SidebarLayoutAdapter::adapt($data);

        $rowColumns = $adapted['sections'][0]['rows'][0]['columns'];
        $this->assertCount(1, $rowColumns);
        $this->assertSame('col-main', $rowColumns[0]['id']);
        $this->assertSame(12, $rowColumns[0]['settings']['span']);

        $this->assertCount(2, $adapted['sections']);
        $bottomSection = $adapted['sections'][1];
        $this->assertSame('sec-sidebar-adapted-widgets', $bottomSection['id']);
        $this->assertSame(
            'online-users',
            $bottomSection['rows'][0]['columns'][0]['widgets'][0]['component']
        );
    }

    public function testAdaptWithSideKeepsColumnsInPlace(): void
    {
        $data = [
            'sections' => [
                [
                    'id' => 'sec-1',
                    'rows' => [
                        [
                            'id' => 'row-1',
                            'columns' => [
                                [
                                    'id' => 'col-main',
                                    'settings' => ['span' => 8],
                                    'widgets' => [['component' => 'thread-list']],
                                ],
                                [
                                    'id' => 'col-sidebar',
                                    'settings' => ['span' => 4],
                                    'widgets' => [['component' => 'online-users']],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $adapted = SidebarLayoutAdapter::adapt($data, 'side');
        $this->assertCount(1, $adapted['sections']);
        $this->assertCount(2, $adapted['sections'][0]['rows'][0]['columns']);
        $this->assertSame(8, $adapted['sections'][0]['rows'][0]['columns'][0]['settings']['span']);
        $this->assertSame(4, $adapted['sections'][0]['rows'][0]['columns'][1]['settings']['span']);
    }

    public function testAdaptWithSideRestoresExtractedBottomSectionToSidebarColumn(): void
    {
        $bottomData = [
            'sections' => [
                [
                    'id' => 'sec-main',
                    'rows' => [
                        [
                            'id' => 'row-main',
                            'columns' => [
                                [
                                    'id' => 'col-content',
                                    'settings' => ['span' => 12],
                                    'widgets' => [['component' => 'forum-overview']],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'sec-sidebar-adapted-widgets',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-sidebar-adapted-widgets',
                            'columns' => [
                                [
                                    'id' => 'col-sidebar-adapted-widgets',
                                    'settings' => ['span' => 12],
                                    'widgets' => [['component' => 'announcement']],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $adapted = SidebarLayoutAdapter::adapt($bottomData, 'side');
        $this->assertCount(1, $adapted['sections']);
        $cols = $adapted['sections'][0]['rows'][0]['columns'];
        $this->assertCount(2, $cols);
        $this->assertSame('col-content', $cols[0]['id']);
        $this->assertSame(8, $cols[0]['settings']['span']);
        $this->assertSame('col-sidebar', $cols[1]['id']);
        $this->assertSame(4, $cols[1]['settings']['span']);
        $this->assertSame('announcement', $cols[1]['widgets'][0]['component']);
    }

    public function testRoundtripAdaptation(): void
    {
        $original = [
            'sections' => [
                [
                    'id' => 'sec-main',
                    'rows' => [
                        [
                            'id' => 'row-main',
                            'columns' => [
                                [
                                    'id' => 'col-content',
                                    'settings' => ['span' => 8],
                                    'widgets' => [['component' => 'thread-list']],
                                ],
                                [
                                    'id' => 'col-sidebar',
                                    'settings' => ['span' => 4],
                                    'widgets' => [['component' => 'active-members']],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $bottom = SidebarLayoutAdapter::adapt($original, 'bottom');
        $this->assertCount(2, $bottom['sections']);
        $this->assertSame(12, $bottom['sections'][0]['rows'][0]['columns'][0]['settings']['span']);

        $restored = SidebarLayoutAdapter::adapt($bottom, 'side');
        $this->assertCount(1, $restored['sections']);
        $this->assertSame(8, $restored['sections'][0]['rows'][0]['columns'][0]['settings']['span']);
        $this->assertSame(4, $restored['sections'][0]['rows'][0]['columns'][1]['settings']['span']);
        $this->assertSame('active-members', $restored['sections'][0]['rows'][0]['columns'][1]['widgets'][0]['component']);
    }
}
