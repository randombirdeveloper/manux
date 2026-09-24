<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins;

use App\Plugins\DataSaverPlugin\Application\Services\DataSaverMediaFilter;
use App\Plugins\DataSaverPlugin\DataSaverPlugin;
use PHPUnit\Framework\TestCase;

final class DataSaverMediaFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DataSaverPlugin::bootPlugin();
    }

    protected function tearDown(): void
    {
        $plugin = new DataSaverPlugin();
        $plugin->detach();
        parent::tearDown();
    }

    public function testFilterImageConvertsAttributesAndAddsNoscript(): void
    {
        $html = '<div class="post-content"><img src="https://example.com/photo.jpg" srcset="https://example.com/photo-2x.jpg 2x" alt="Sample" class="rounded" /></div>';
        $result = DataSaverMediaFilter::filterHtml($html);

        $withoutNoscript = (string)preg_replace('/<noscript>.*?<\/noscript>/s', '', $result);
        self::assertStringNotContainsString(' src="https://example.com/photo.jpg"', $withoutNoscript);
        self::assertStringContainsString('data-src="https://example.com/photo.jpg"', $result);
        self::assertStringContainsString('data-srcset="https://example.com/photo-2x.jpg 2x"', $result);
        self::assertStringContainsString('data-media-type="image"', $result);
        self::assertStringContainsString('class="rounded data-saver-media"', $result);
        self::assertStringContainsString('<noscript>', $result);
    }

    public function testFilterDetectsAvatar(): void
    {
        $html = '<img src="https://example.com/avatar.png" class="avatar w-10 h-10" alt="User Avatar" />';
        $result = DataSaverMediaFilter::filterHtml($html);

        self::assertStringContainsString('data-media-type="avatar"', $result);
        self::assertStringContainsString('data-src="https://example.com/avatar.png"', $result);
    }

    public function testFilterVideoAndAudio(): void
    {
        $videoHtml = '<video src="https://example.com/clip.mp4" poster="https://example.com/preview.jpg" autoplay><source src="https://example.com/alt.mp4" /></video>';
        $result = DataSaverMediaFilter::filterHtml($videoHtml);

        self::assertStringNotContainsString('autoplay', $result);
        self::assertStringContainsString('preload="none"', $result);
        self::assertStringContainsString('data-poster="https://example.com/preview.jpg"', $result);
        self::assertStringContainsString('data-src="https://example.com/clip.mp4"', $result);
        self::assertStringContainsString('data-media-type="video"', $result);

        $audioHtml = '<audio src="https://example.com/track.mp3" autoplay></audio>';
        $audioResult = DataSaverMediaFilter::filterHtml($audioHtml);

        self::assertStringNotContainsString('autoplay', $audioResult);
        self::assertStringContainsString('data-src="https://example.com/track.mp3"', $audioResult);
        self::assertStringContainsString('preload="none"', $audioResult);
    }

    public function testFilterIframe(): void
    {
        $html = '<iframe src="https://www.youtube-nocookie.com/embed/xyz" width="560" height="315"></iframe>';
        $result = DataSaverMediaFilter::filterHtml($html);

        self::assertStringNotContainsString(' src="https://www.youtube', $result);
        self::assertStringContainsString('data-src="https://www.youtube-nocookie.com/embed/xyz"', $result);
        self::assertStringContainsString('data-media-type="iframe"', $result);
    }

    public function testFilterBackgroundImage(): void
    {
        $html = '<div class="banner-hero" style="background-image: url(\'https://example.com/banner.jpg\'); height: 200px;"></div>';
        $result = DataSaverMediaFilter::filterHtml($html);

        self::assertStringNotContainsString('background-image', $result);
        self::assertStringContainsString('data-bg-image="https://example.com/banner.jpg"', $result);
        self::assertStringContainsString('data-saver-bg', $result);
    }

    public function testExemptionsAreNotModified(): void
    {
        $logoHtml = '<img src="/assets/img/logo.svg" class="site-logo" alt="Logo" />';
        self::assertSame($logoHtml, DataSaverMediaFilter::filterHtml($logoHtml));

        $exemptHtml = '<img src="https://example.com/badge.png" data-no-data-saver alt="Exempt Badge" />';
        self::assertSame($exemptHtml, DataSaverMediaFilter::filterHtml($exemptHtml));
    }

    public function testDetachedPluginDoesNotModifyHtml(): void
    {
        $plugin = new DataSaverPlugin();
        $plugin->detach();

        $html = '<img src="https://example.com/photo.jpg" alt="Photo" />';
        self::assertSame($html, DataSaverMediaFilter::filterHtml($html));
    }
}
