<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\View\ResponsivePicture;
use PHPUnit\Framework\TestCase;

final class ResponsivePictureTest extends TestCase
{
    public function testRenderDefaultLazyLoading(): void
    {
        $html = ResponsivePicture::render(
            fallback: 'https://forum.test/img/post.jpg',
            variants: [
                'webp' => [400 => 'post-400.webp', 800 => 'post-800.webp'],
            ],
            alt: 'Post image',
            className: 'post-img',
            width: 800,
            height: 450
        );

        $this->assertStringContainsString('<picture>', $html);
        $this->assertStringContainsString('type="image/webp"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('decoding="async"', $html);
        $this->assertStringContainsString('width="800"', $html);
        $this->assertStringContainsString('height="450"', $html);
        $this->assertStringContainsString('alt="Post image"', $html);
    }

    public function testRenderEagerWithHighFetchpriorityForLcp(): void
    {
        $html = ResponsivePicture::render(
            fallback: 'https://forum.test/img/hero.jpg',
            variants: [
                'avif' => [1200 => 'hero-1200.avif'],
                'webp' => [1200 => 'hero-1200.webp'],
            ],
            alt: 'Hero banner',
            className: 'hero-banner',
            width: 1200,
            height: 600,
            loading: 'eager',
            fetchpriority: 'high',
            sizes: '100vw'
        );

        $this->assertStringContainsString('loading="eager"', $html);
        $this->assertStringNotContainsString('decoding="async"', $html);
        $this->assertStringContainsString('fetchpriority="high"', $html);
        $this->assertStringContainsString('sizes="100vw"', $html);
        $this->assertStringContainsString('type="image/avif"', $html);
        $this->assertStringContainsString('type="image/webp"', $html);
    }

    public function testRenderCustomSizes(): void
    {
        $html = ResponsivePicture::render(
            fallback: 'https://forum.test/img/avatar.jpg',
            variants: [],
            alt: 'User Avatar',
            className: 'avatar',
            width: 64,
            height: 64,
            loading: 'lazy',
            fetchpriority: null,
            sizes: '64px'
        );

        $this->assertStringContainsString('width="64"', $html);
        $this->assertStringContainsString('height="64"', $html);
        $this->assertStringNotContainsString('<source', $html);
    }
}
