<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Application\DTOs\EmbedDescriptor;
use App\Infrastructure\Services\Embed\EmbedProviderRegistry;
use PHPUnit\Framework\TestCase;

final class EmbedProviderRegistryTest extends TestCase
{
    private EmbedProviderRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new EmbedProviderRegistry();
    }

    public function testYouTubeWatchUrlParsing(): void
    {
        $descriptor = $this->registry->parseUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
        self::assertNotNull($descriptor);
        self::assertSame('youtube', $descriptor->provider);
        self::assertSame('dQw4w9WgXcQ', $descriptor->id);
        self::assertSame('video', $descriptor->kind);
    }

    public function testYouTubeShortUrlParsing(): void
    {
        $descriptor = $this->registry->parseUrl('https://youtu.be/dQw4w9WgXcQ');
        self::assertNotNull($descriptor);
        self::assertSame('youtube', $descriptor->provider);
        self::assertSame('dQw4w9WgXcQ', $descriptor->id);
    }

    public function testYouTubeShortsUrlParsing(): void
    {
        $descriptor = $this->registry->parseUrl('https://www.youtube.com/shorts/dQw4w9WgXcQ');
        self::assertNotNull($descriptor);
        self::assertSame('youtube', $descriptor->provider);
        self::assertSame('dQw4w9WgXcQ', $descriptor->id);
    }

    public function testVimeoUrlParsing(): void
    {
        $descriptor = $this->registry->parseUrl('https://vimeo.com/76979871');
        self::assertNotNull($descriptor);
        self::assertSame('vimeo', $descriptor->provider);
        self::assertSame('76979871', $descriptor->id);
    }

    public function testTwitchUrlParsing(): void
    {
        $clip = $this->registry->parseUrl('https://clips.twitch.tv/FrailTameGrasshopper');
        self::assertNotNull($clip);
        self::assertSame('twitch', $clip->provider);
        self::assertSame('FrailTameGrasshopper', $clip->id);
        self::assertSame('clip', $clip->kind);

        $video = $this->registry->parseUrl('https://www.twitch.tv/videos/123456789');
        self::assertNotNull($video);
        self::assertSame('twitch', $video->provider);
        self::assertSame('123456789', $video->id);
        self::assertSame('video', $video->kind);
    }

    public function testEmbedMarkdownSyntaxResolution(): void
    {
        $descriptor = $this->registry->resolve('[[embed provider="youtube" id="dQw4w9WgXcQ" kind="video" title="Demo Video"]]');
        self::assertNotNull($descriptor);
        self::assertSame('youtube', $descriptor->provider);
        self::assertSame('dQw4w9WgXcQ', $descriptor->id);
        self::assertSame('Demo Video', $descriptor->title);
    }

    public function testRenderEmbedGeneratesSafePlayerMarkup(): void
    {
        $descriptor = new EmbedDescriptor(provider: 'youtube', id: 'dQw4w9WgXcQ', kind: 'video', title: 'Test Player');
        $html = $this->registry->renderEmbed($descriptor);

        self::assertStringContainsString('rich-embed--youtube', $html);
        self::assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $html);
        self::assertStringContainsString('data-embed-src', $html);
        self::assertStringContainsString('data-action="load-embed"', $html);
    }

    public function testUnsupportedProviderReturnsUnavailableCard(): void
    {
        $descriptor = new EmbedDescriptor(provider: 'unsupported', id: '12345', kind: 'video');
        $html = $this->registry->renderEmbed($descriptor);

        self::assertStringContainsString('rich-embed--unavailable', $html);
    }

    public function testInvalidUrlReturnsNull(): void
    {
        self::assertNull($this->registry->parseUrl('https://malicious-site.com/watch?v=12345'));
        self::assertNull($this->registry->parseUrl('javascript:alert(1)'));
        self::assertNull($this->registry->resolve('not an embed'));
    }
}
