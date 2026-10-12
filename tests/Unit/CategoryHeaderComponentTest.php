<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Entities\Category;
use App\View\Components\Forum\CategoryHeaderComponent;
use PHPUnit\Framework\TestCase;

final class CategoryHeaderComponentTest extends TestCase
{
    public function testBannerAndThumbnailRenderAsSeparateImages(): void
    {
        $category = new Category();
        $category->id = 7;
        $category->name = 'Naruto';
        $category->slug = 'naruto';
        $category->image = '/uploads/categories/naruto-thumbnail.webp';
        $category->banner_image = '/uploads/categories/naruto-banner.webp';

        $html = (new CategoryHeaderComponent())->render([], [
            'category' => $category,
            'can_create_thread' => false,
        ]);

        self::assertStringContainsString('category-header-card--with-banner', $html);
        self::assertStringContainsString("class='category-header__banner-image'", $html);
        self::assertStringContainsString("class='category-header__thumbnail'", $html);
        self::assertStringContainsString('/uploads/categories/naruto-banner.webp', $html);
        self::assertStringContainsString('/uploads/categories/naruto-thumbnail.webp', $html);
    }

    public function testHeaderKeepsCompactLayoutWithoutBanner(): void
    {
        $category = new Category();
        $category->id = 8;
        $category->name = 'General';
        $category->slug = 'general';

        $html = (new CategoryHeaderComponent())->render([], [
            'category' => $category,
            'can_create_thread' => false,
        ]);

        self::assertStringNotContainsString('category-header-card--with-banner', $html);
        self::assertStringNotContainsString('category-header__banner-image', $html);
        self::assertStringContainsString('fa-folder', $html);
    }
}
