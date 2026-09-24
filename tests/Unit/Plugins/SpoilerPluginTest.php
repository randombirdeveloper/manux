<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Core\Container;
use App\Events\Hook;
use App\Plugins\SpoilerPlugin\Services\SpoilerParser;
use App\Plugins\SpoilerPlugin\SpoilerPlugin;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class SpoilerPluginTest extends TestCase
{
    private SpoilerParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new SpoilerParser();
    }

    protected function tearDown(): void
    {
        Hook::clearHooks();
        parent::tearDown();
    }

    public function testParseCollapseSpoilerWithoutTitle(): void
    {
        $input = '[spoiler]Gizli Bilgi[/spoiler]';
        $output = $this->parser->parse($input);

        self::assertStringContainsString('spoiler-widget--collapse', $output);
        self::assertStringContainsString('<details', $output);
        self::assertStringContainsString('</details>', $output);
        self::assertStringContainsString('Gizli Bilgi', $output);
        self::assertStringContainsString('spoiler-widget__summary', $output);
    }

    public function testParseCollapseSpoilerWithCustomTitle(): void
    {
        $input = '[spoiler title="Olayın Sonu"]Kahraman kazanır[/spoiler]';
        $output = $this->parser->parse($input);

        self::assertStringContainsString('spoiler-widget--collapse', $output);
        self::assertStringContainsString('Olayın Sonu', $output);
        self::assertStringContainsString('Kahraman kazanır', $output);
    }

    public function testParseBlurSpoiler(): void
    {
        $input = '[spoiler type="blur"]Bulanık Gösterim[/spoiler]';
        $output = $this->parser->parse($input);

        self::assertStringContainsString('spoiler-widget--blur', $output);
        self::assertStringContainsString('data-spoiler="blur"', $output);
        self::assertStringContainsString('tabindex="0"', $output);
        self::assertStringContainsString('role="button"', $output);
        self::assertStringContainsString('spoiler-widget__blur-content', $output);
        self::assertStringContainsString('Bulanık Gösterim', $output);
    }

    public function testParseBlurSpoilerWithCustomTitle(): void
    {
        $input = '[spoiler type="blur" title="Görmek için tıkla"]Gizli Metin[/spoiler]';
        $output = $this->parser->parse($input);

        self::assertStringContainsString('spoiler-widget--blur', $output);
        self::assertStringContainsString('Gizli Metin', $output);
    }

    public function testXssSanitizationInTitle(): void
    {
        $malicious = '[spoiler title="<script>alert(1)</script>"]İçerik[/spoiler]';
        $output = $this->parser->parse($malicious);

        self::assertStringNotContainsString('<script>', $output);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $output);
    }

    public function testMultipleSpoilersInOneText(): void
    {
        $input = 'Normal başlangıç [spoiler]Gizli 1[/spoiler] orta kısım [spoiler type="blur"]Bulanık 2[/spoiler] bitiş.';
        $output = $this->parser->parse($input);

        self::assertStringContainsString('Normal başlangıç', $output);
        self::assertStringContainsString('spoiler-widget--collapse', $output);
        self::assertStringContainsString('Gizli 1', $output);
        self::assertStringContainsString('spoiler-widget--blur', $output);
        self::assertStringContainsString('Bulanık 2', $output);
        self::assertStringContainsString('bitiş.', $output);
    }

    public function testPluginLifecycleAttachAndDetach(): void
    {
        $container = new Container();
        $plugin = new SpoilerPlugin($container);

        $plugin->register($container);
        $plugin->boot($container);

        self::assertTrue($plugin->isAttached());

        $engine = ThemeHookEngine::getInstance();
        $toolbarHtml = $engine->renderHook('threads_editor_toolbar');
        self::assertNotEmpty($toolbarHtml);
        self::assertStringContainsString('btnInsertSpoiler', $toolbarHtml);

        $plugin->detach();
        self::assertFalse($plugin->isAttached());

        $toolbarAfterDetach = $engine->renderHook('threads_editor_toolbar');
        self::assertStringNotContainsString('btnInsertSpoiler', $toolbarAfterDetach);
    }

    public function testPluginContentFilterHook(): void
    {
        $container = new Container();
        $plugin = new SpoilerPlugin($container);

        $plugin->register($container);
        $plugin->boot($container);

        $content = 'Test [spoiler]Korumalı Alan[/spoiler] içerik.';

        $filtered = Hook::applyFilters('post.content.filter', $content);
        self::assertStringContainsString('spoiler-widget--collapse', $filtered);
        self::assertStringContainsString('Korumalı Alan', $filtered);

        $plugin->detach();

        $filteredDetached = Hook::applyFilters('post.content.filter', $content);
        self::assertStringNotContainsString('spoiler-widget--collapse', $filteredDetached);
        self::assertStringNotContainsString('Korumalı Alan', $filteredDetached);
        self::assertStringContainsString('spoiler-widget--masked', $filteredDetached);
    }

    public function testStripSpoilersFailsClosedWithMaskedPlaceholder(): void
    {
        $input = 'Normal başlangıç [spoiler]Gizli Bilgi 123[/spoiler] bitiş.';
        $stripped = $this->parser->stripSpoilers($input);

        self::assertStringNotContainsString('Gizli Bilgi 123', $stripped);
        self::assertStringContainsString('spoiler-widget--masked', $stripped);
    }

    public function testSpoilerAssetsRegisteredAndEnqueued(): void
    {
        $loader = \App\View\Theme\StyleLoader::getInstance();
        $loader->clear();

        $plugin = new SpoilerPlugin();
        $plugin->attach();

        $loader->enqueue('spoiler_css');
        $loader->enqueue('spoiler_js');

        $styles = $loader->renderStyles();
        self::assertStringContainsString('/plugins/spoiler/spoiler.css', $styles);

        $scripts = $loader->renderScripts(true);
        self::assertStringContainsString('/plugins/spoiler/spoiler.js', $scripts);

        $plugin->detach();
    }
}
