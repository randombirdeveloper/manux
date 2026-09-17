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
}
