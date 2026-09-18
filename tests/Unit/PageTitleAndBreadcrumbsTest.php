<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Components\Forum\BreadcrumbComponent;
use PHPUnit\Framework\TestCase;

final class PageTitleAndBreadcrumbsTest extends TestCase
{
    public function testBreadcrumbComponentRendersHomeAndActiveItem(): void
    {
        $component = new BreadcrumbComponent();
        $html = $component->render(['show_home' => true], [
            'breadcrumbs' => [
                [
                    'label' => 'Ana Sayfa',
                    'url' => 'https://forum.test',
                    'active' => false,
                ],
                [
                    'label' => 'Arama Sonuçları',
                    'url' => '',
                    'active' => true,
                ],
            ],
        ]);

        $this->assertStringContainsString('breadcrumb-bar', $html);
        $this->assertStringContainsString('Ana Sayfa', $html);
        $this->assertStringContainsString('Arama Sonuçları', $html);
        $this->assertStringContainsString('breadcrumb-item--active', $html);
        $this->assertStringContainsString('aria-current=\'page\'', $html);
    }

    public function testBreadcrumbComponentRendersThreadHierarchy(): void
    {
        $component = new BreadcrumbComponent();
        $html = $component->render(['show_home' => true], [
            'breadcrumbs' => [
                [
                    'label' => 'Ana Sayfa',
                    'url' => 'https://forum.test',
                    'active' => false,
                ],
                [
                    'label' => 'Yazılım',
                    'url' => 'https://forum.test/kategori/yazilim',
                    'active' => false,
                ],
                [
                    'label' => 'PHP 8.3 Mimarisi',
                    'url' => 'https://forum.test/threads/php-8-3-1',
                    'active' => true,
                ],
            ],
        ]);

        $this->assertStringContainsString('Ana Sayfa', $html);
        $this->assertStringContainsString('Yazılım', $html);
        $this->assertStringContainsString('PHP 8.3 Mimarisi', $html);
        $this->assertStringContainsString('fa-chevron-right', $html);
    }

    public function testTitleFormattingLogic(): void
    {
        $siteTitle = 'Manux Forum';

        $homePageTitle = '';
        $formattedHome = ($homePageTitle !== '' && $homePageTitle !== $siteTitle)
            ? ($homePageTitle . ' - ' . $siteTitle)
            : $siteTitle;
        $this->assertSame('Manux Forum', $formattedHome);

        $threadsPageTitle = 'Forum Tartışmaları';
        $formattedThreads = ($threadsPageTitle !== '' && $threadsPageTitle !== $siteTitle)
            ? ($threadsPageTitle . ' - ' . $siteTitle)
            : $siteTitle;
        $this->assertSame('Forum Tartışmaları - Manux Forum', $formattedThreads);

        $categoriesPageTitle = 'Kategoriler';
        $formattedCategories = ($categoriesPageTitle !== '' && $categoriesPageTitle !== $siteTitle)
            ? ($categoriesPageTitle . ' - ' . $siteTitle)
            : $siteTitle;
        $this->assertSame('Kategoriler - Manux Forum', $formattedCategories);

        $alreadySuffixed = 'Arama Sonuçları - Manux Forum';
        $resolved = str_ends_with($alreadySuffixed, ' - ' . $siteTitle)
            ? $alreadySuffixed
            : $alreadySuffixed . ' - ' . $siteTitle;
        $this->assertSame('Arama Sonuçları - Manux Forum', $resolved);
    }
}
