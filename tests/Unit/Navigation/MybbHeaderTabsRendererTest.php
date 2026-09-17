<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use App\I18n\Translator;
use App\Navigation\MybbHeaderTabsRenderer;
use PHPUnit\Framework\TestCase;

final class MybbHeaderTabsRendererTest extends TestCase
{
    public function testRendersSimpleTab(): void
    {
        $renderer = new MybbHeaderTabsRenderer(new Translator());
        $tabs = [
            'overview' => [
                'key' => 'overview',
                'route' => 'admin.dashboard',
                'label' => 'admin.nav.dashboard',
                'icon' => 'fa-home',
            ],
        ];

        $html = $renderer->render($tabs, 'overview');
        self::assertStringContainsString('fa-home', $html);
        self::assertStringContainsString('bg-brand-600/15', $html);
    }

    public function testRendersDropdownTabWithChildren(): void
    {
        $renderer = new MybbHeaderTabsRenderer(new Translator());
        $tabs = [
            'group' => [
                'key' => 'group',
                'label' => 'admin.nav.content',
                'icon' => 'fa-folder',
                'children' => [
                    [
                        'key' => 'item_1',
                        'route' => 'admin.dashboard',
                        'label' => 'admin.nav.dashboard',
                        'icon' => 'fa-list',
                    ],
                ],
            ],
        ];

        $html = $renderer->render($tabs, 'item_1');
        self::assertStringContainsString('mybb-dropdown-menu-group', $html);
        self::assertStringContainsString('fa-list', $html);
        self::assertStringContainsString('bg-brand-600 text-white font-semibold', $html);
    }
}
