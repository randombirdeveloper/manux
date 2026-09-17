<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\SeoMetadata;
use App\Seo\SeoMetadataRenderer;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class SeoMetadataRendererTest extends TestCase
{
    private SeoMetadataRenderer $renderer;

    protected function setUp(): void
    {
        $this->renderer = new SeoMetadataRenderer();
    }

    public function testRendersTitle(): void
    {
        $meta = new SeoMetadata();
        $meta->title = 'Test Konu Başlığı';

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('<title>Test Konu Başlığı</title>', $html);
    }

    public function testRendersDescription(): void
    {
        $meta = new SeoMetadata();
        $meta->description = 'Kısa açıklama';

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('<meta name="description" content="Kısa açıklama">', $html);
    }

    public function testRendersCanonical(): void
    {
        $meta = new SeoMetadata();
        $meta->canonicalUrl = 'https://forum.test/threads/42';

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('<link rel="canonical" href="https://forum.test/threads/42">', $html);
    }

    public function testRendersRobots(): void
    {
        $meta = new SeoMetadata();
        $meta->robots = 'noindex,follow';

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', $html);
    }

    public function testRendersOpenGraph(): void
    {
        $meta = new SeoMetadata();
        $meta->title = 'OG Başlık';
        $meta->ogType = 'article';
        $meta->ogSiteName = 'Forum';
        $meta->canonicalUrl = 'https://forum.test/threads/1';
        $meta->locale = 'tr';

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertStringContainsString('<meta property="og:site_name" content="Forum">', $html);
        $this->assertStringContainsString('<meta property="og:title" content="OG Başlık">', $html);
        $this->assertStringContainsString('<meta property="og:locale" content="tr_TR">', $html);
    }

    public function testRendersTwitter(): void
    {
        $meta = new SeoMetadata();
        $meta->title = 'Twitter Başlık';
        $meta->description = 'Twitter açıklama';

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        $this->assertStringContainsString('<meta name="twitter:title" content="Twitter Başlık">', $html);
    }

    public function testRendersHreflang(): void
    {
        $meta = new SeoMetadata();
        $meta->hreflangLinks = [
            'tr' => 'https://forum.test/threads/42',
            'en' => 'https://forum.test/en/threads/42',
        ];
        $meta->xDefaultUrl = 'https://forum.test/threads/42';

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('hreflang="tr"', $html);
        $this->assertStringContainsString('hreflang="en"', $html);
        $this->assertStringContainsString('hreflang="x-default"', $html);
    }

    public function testRendersPagination(): void
    {
        $meta = new SeoMetadata();
        $meta->prevPageUrl = 'https://forum.test/threads/42?page=1';
        $meta->nextPageUrl = 'https://forum.test/threads/42?page=3';

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('<link rel="prev" href="https://forum.test/threads/42?page=1">', $html);
        $this->assertStringContainsString('<link rel="next" href="https://forum.test/threads/42?page=3">', $html);
    }

    public function testRendersStructuredData(): void
    {
        $meta = new SeoMetadata();
        $meta->structuredData = [
            '@context' => 'https://schema.org',
            '@type' => 'DiscussionForumPosting',
            'headline' => 'Test',
        ];

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('<script type="application/ld+json">', $html);
        $this->assertStringContainsString('DiscussionForumPosting', $html);
    }

    public function testStructuredDataEscapesScriptTag(): void
    {
        $meta = new SeoMetadata();
        $meta->structuredData = [
            '@context' => 'https://schema.org',
            '@type' => 'DiscussionForumPosting',
            'text' => 'XSS test </script><script>alert(1)</script>',
        ];

        $html = $this->renderer->render($meta);
        $this->assertStringNotContainsString('</script><script>', $html);
        $this->assertStringContainsString('<\\/script>', $html);
    }

    public function testEscapesHtmlSpecialChars(): void
    {
        $meta = new SeoMetadata();
        $meta->title = 'Title with "quotes" & <special> chars';

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('&amp;', $html);
        $this->assertStringContainsString('&lt;special&gt;', $html);
    }

    public function testEmptyMetadataProducesMinimalOutput(): void
    {
        $meta = new SeoMetadata();
        $html = $this->renderer->render($meta);

        $this->assertStringNotContainsString('<title>', $html);
        $this->assertStringNotContainsString('<meta name="description"', $html);
        $this->assertStringContainsString('<meta name="robots"', $html);
        $this->assertStringContainsString('<meta name="twitter:card"', $html);
    }

    public function testDoesNotRenderEmptyKeywords(): void
    {
        $meta = new SeoMetadata();
        $meta->keywords = '';

        $html = $this->renderer->render($meta);
        $this->assertStringNotContainsString('keywords', $html);
    }

    public function testRendersKeywords(): void
    {
        $meta = new SeoMetadata();
        $meta->keywords = 'forum, tartışma, topluluk';

        $html = $this->renderer->render($meta);
        $this->assertStringContainsString('<meta name="keywords" content="forum, tartışma, topluluk">', $html);
    }
}
