<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Plugins\BlogPlugin\BlogPlugin;
use App\Plugins\BlogPlugin\Components\BlogCategoriesComponent;
use App\Plugins\BlogPlugin\Components\BlogPopularPostsComponent;
use App\Plugins\BlogPlugin\Components\BlogSearchComponent;
use App\Plugins\BlogPlugin\Components\BlogTagsComponent;
use App\Plugins\BlogPlugin\Domain\Entities\BlogCategory;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Entities\BlogTag;
use App\Plugins\BlogPlugin\Domain\Enums\BlogTagStyle;
use App\View\Components\ComponentRegistry;
use PHPUnit\Framework\TestCase;

final class BlogComponentsTest extends TestCase
{
    public function testBlogSearchComponentMetadataAndRendering(): void
    {
        $comp = new BlogSearchComponent();
        self::assertSame('blog_search', $comp->getName());
        self::assertSame('blog', $comp->getCategory());
        self::assertSame('magnifying-glass', $comp->getIcon());

        $html = $comp->render([], [
            'search' => 'test search query',
            'scope' => 'title',
            'sort' => 'newest',
            'hasActiveFilters' => true,
            'categories' => [],
            'tags' => [],
        ]);

        self::assertStringContainsString('id="blog-filter-form"', $html);
        self::assertStringContainsString('id="blog-filter-toggle"', $html);
        self::assertStringContainsString('id="blog-filter-fields-panel"', $html);
        self::assertStringContainsString('blog-filter-form__search-wrap', $html);
        self::assertStringContainsString('value="test search query"', $html);
        self::assertStringContainsString('id="filter-scope"', $html);
    }

    public function testBlogCategoriesComponentMetadataAndRendering(): void
    {
        $comp = new BlogCategoriesComponent();
        self::assertSame('blog_categories', $comp->getName());
        self::assertSame('blog', $comp->getCategory());
        self::assertSame('folder-open', $comp->getIcon());

        $cat = $this->createMock(BlogCategory::class);
        $cat->method('getId')->willReturn(1);
        $cat->method('getName')->willReturn('Teknoloji');
        $cat->method('getSlug')->willReturn('teknoloji');
        $cat->method('getColor')->willReturn('#3B82F6');
        $cat->method('getPostCount')->willReturn(5);

        $html = $comp->render([], [
            'categories' => [$cat],
            'activeCategory' => $cat,
        ]);

        self::assertStringContainsString('blog-widget', $html);
        self::assertStringContainsString('Teknoloji', $html);
        self::assertStringContainsString('#3B82F6', $html);
        self::assertStringContainsString('is-active', $html);
        self::assertStringContainsString('5', $html);
    }

    public function testBlogTagsComponentMetadataAndRendering(): void
    {
        $comp = new BlogTagsComponent();
        self::assertSame('blog_tags', $comp->getName());
        self::assertSame('blog', $comp->getCategory());
        self::assertSame('tags', $comp->getIcon());

        $tag = $this->createMock(BlogTag::class);
        $tag->method('getId')->willReturn(2);
        $tag->method('getName')->willReturn('php');
        $tag->method('getSlug')->willReturn('php');
        $tag->method('getColor')->willReturn('#777BB4');
        $tag->method('getStyle')->willReturn(BlogTagStyle::BADGE);

        $html = $comp->render([], [
            'tags' => [$tag],
            'activeTag' => $tag,
        ]);

        self::assertStringContainsString('blog-widget', $html);
        self::assertStringContainsString('#php', $html);
        self::assertStringContainsString('#777BB4', $html);
        self::assertStringContainsString('is-active', $html);
    }

    public function testBlogPopularPostsComponentMetadataAndRendering(): void
    {
        $comp = new BlogPopularPostsComponent();
        self::assertSame('blog_popular_posts', $comp->getName());
        self::assertSame('blog', $comp->getCategory());
        self::assertSame('fire', $comp->getIcon());

        $rev = $this->createMock(BlogPostRevision::class);
        $rev->method('getTitle')->willReturn('Populer Blog Post');

        $post = $this->createMock(BlogPost::class);
        $post->method('getLiveRevision')->willReturn($rev);
        $post->method('getSlug')->willReturn('populer-blog-post');
        $post->method('getViewCount')->willReturn(150);
        $post->method('getReadingTime')->willReturn(4);

        $html = $comp->render([], [
            'popularPosts' => [$post],
        ]);

        self::assertStringContainsString('blog-widget', $html);
        self::assertStringContainsString('Populer Blog Post', $html);
        self::assertStringContainsString('150', $html);
        self::assertStringContainsString('4', $html);
    }

    public function testBlogComponentsRegisteredInRegistry(): void
    {
        $plugin = new BlogPlugin();
        $plugin->attach();

        $registry = ComponentRegistry::getInstance();
        self::assertNotNull($registry->get('blog_search'));
        self::assertNotNull($registry->get('blog_categories'));
        self::assertNotNull($registry->get('blog_tags'));
        self::assertNotNull($registry->get('blog_popular_posts'));

        self::assertSame('blog', $registry->get('blog_search')->getCategory());
        self::assertSame('blog', $registry->get('blog_categories')->getCategory());
        self::assertSame('blog', $registry->get('blog_tags')->getCategory());
        self::assertSame('blog', $registry->get('blog_popular_posts')->getCategory());
    }

    public function testBlogCoverPlaceholderHelper(): void
    {
        self::assertTrue(function_exists('render_blog_cover_placeholder'));

        $normalSvg = render_blog_cover_placeholder(42, 'Test Title', 'normal');
        self::assertStringContainsString('blog-cover-placeholder', $normalSvg);
        self::assertStringContainsString('svg', $normalSvg);
        self::assertStringContainsString('data-placeholder-id="42"', $normalSvg);
        self::assertStringContainsString('fa-regular fa-image', $normalSvg);

        $largeSvg = render_blog_cover_placeholder(42, 'Test Title', 'large');
        self::assertStringContainsString('blog-cover-placeholder--large', $largeSvg);
        self::assertStringContainsString('blog-cover-placeholder__badge', $largeSvg);
    }

    public function testBlogSliderRendersPosterAndLandscapeTypesBasedOnTaxonomy(): void
    {
        $statsService = $this->createMock(\App\Plugins\BlogPlugin\Application\Services\BlogStatsService::class);
        $settingsService = $this->createMock(\App\Plugins\BlogPlugin\Application\Services\BlogSettingsService::class);
        $settingsService->method('get')->willReturnCallback(fn ($key, $default) => match ($key) {
            'slider_enabled' => true,
            'slider_period' => '30d',
            'slider_limit' => 5,
            'slider_autoplay' => false,
            default => $default,
        });

        $animeCat = $this->createMock(BlogCategory::class);
        $animeCat->method('getSlug')->willReturn('anime-series');
        $animeCat->method('getName')->willReturn('Anime');
        $animeCat->method('getColor')->willReturn('#e11d48');

        $rev1 = $this->createMock(BlogPostRevision::class);
        $rev1->method('getTitle')->willReturn('Solo Leveling Review');
        $rev1->method('getCoverImagePath')->willReturn('/uploads/blog/solo-leveling.webp');
        $rev1->method('isAiGenerated')->willReturn(false);

        $post1 = $this->createMock(BlogPost::class);
        $post1->method('getLiveRevision')->willReturn($rev1);
        $post1->method('getSlug')->willReturn('solo-leveling-review');
        $post1->method('getCategories')->willReturn([$animeCat]);
        $post1->method('getTags')->willReturn([]);
        $post1->method('getReadingTime')->willReturn(5);
        $post1->method('getViewCount')->willReturn(350);

        $techCat = $this->createMock(BlogCategory::class);
        $techCat->method('getSlug')->willReturn('technology');
        $techCat->method('getName')->willReturn('Teknoloji');
        $techCat->method('getColor')->willReturn('#3b82f6');

        $rev2 = $this->createMock(BlogPostRevision::class);
        $rev2->method('getTitle')->willReturn('PHP 8.4 New Features');
        $rev2->method('getCoverImagePath')->willReturn('/uploads/blog/php84.webp');
        $rev2->method('isAiGenerated')->willReturn(false);

        $post2 = $this->createMock(BlogPost::class);
        $post2->method('getLiveRevision')->willReturn($rev2);
        $post2->method('getSlug')->willReturn('php-84-features');
        $post2->method('getCategories')->willReturn([$techCat]);
        $post2->method('getTags')->willReturn([]);
        $post2->method('getReadingTime')->willReturn(3);
        $post2->method('getViewCount')->willReturn(120);

        $rev3 = $this->createMock(BlogPostRevision::class);
        $rev3->method('getTitle')->willReturn('General Announcement');
        $rev3->method('getCoverImagePath')->willReturn('');
        $rev3->method('isAiGenerated')->willReturn(false);

        $post3 = $this->createMock(BlogPost::class);
        $post3->method('getLiveRevision')->willReturn($rev3);
        $post3->method('getSlug')->willReturn('general-announcement');
        $post3->method('getCategories')->willReturn([$techCat]);
        $post3->method('getTags')->willReturn([]);
        $post3->method('getReadingTime')->willReturn(2);
        $post3->method('getViewCount')->willReturn(80);

        $statsService->method('getPopularPosts')->willReturn([$post1, $post2, $post3]);

        $slider = new \App\Plugins\BlogPlugin\Components\BlogSliderComponent($statsService, $settingsService);
        $html = $slider->render(['enabled' => true]);

        self::assertStringContainsString('data-cover-type="poster"', $html);
        self::assertStringContainsString('blog-hero-slide__cover-wrap--poster', $html);
        self::assertStringContainsString('blog-hero-slide__cover-backdrop', $html);
        self::assertStringContainsString('blog-hero-slide__cover--poster', $html);

        self::assertStringContainsString('data-cover-type="landscape"', $html);
        self::assertStringContainsString('blog-hero-slide__cover-wrap--landscape', $html);
        self::assertStringContainsString('blog-hero-slide__cover--landscape', $html);

        self::assertStringContainsString('data-cover-type="placeholder"', $html);
        self::assertStringContainsString('blog-hero-slide__cover-wrap--placeholder', $html);

        self::assertStringContainsString('width="600" height="360"', $html);
    }
}
