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
}
