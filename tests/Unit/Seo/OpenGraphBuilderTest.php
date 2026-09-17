<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\OpenGraphBuilder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class OpenGraphBuilderTest extends TestCase
{
    public function testBuildTagsBuildsDefaultTags(): void
    {
        $builder = new OpenGraphBuilder();
        $tags = $builder->buildTags([
            'title' => 'Test Thread Title',
            'description' => 'A brief summary of the thread.',
            'url' => 'https://forum.test/threads/1',
            'image' => 'https://forum.test/cover.jpg',
            'type' => 'article',
        ], 'My Forum');

        self::assertSame('My Forum', $tags['og:site_name']);
        self::assertSame('article', $tags['og:type']);
        self::assertSame('Test Thread Title', $tags['og:title']);
        self::assertSame('A brief summary of the thread.', $tags['og:description']);
        self::assertSame('https://forum.test/threads/1', $tags['og:url']);
        self::assertSame('https://forum.test/cover.jpg', $tags['og:image']);
        self::assertSame('summary_large_image', $tags['twitter:card']);
        self::assertSame('Test Thread Title', $tags['twitter:title']);
        self::assertSame('https://forum.test/cover.jpg', $tags['twitter:image']);
    }

    public function testToHtmlRendersMetaTagsEscaped(): void
    {
        $builder = new OpenGraphBuilder();
        $tags = [
            'og:title' => 'Special & "Characters"',
            'twitter:card' => 'summary',
        ];

        $html = $builder->toHtml($tags);

        self::assertStringContainsString('property="og:title"', $html);
        self::assertStringContainsString('content="Special &amp; &quot;Characters&quot;"', $html);
        self::assertStringContainsString('name="twitter:card"', $html);
        self::assertStringContainsString('content="summary"', $html);
    }
}
