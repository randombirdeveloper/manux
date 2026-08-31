<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Theme\StyleLoader;
use PHPUnit\Framework\TestCase;

final class StyleLoaderTest extends TestCase
{
    private StyleLoader $loader;

    protected function setUp(): void
    {
        $this->loader = StyleLoader::getInstance();
        $this->loader->clear();
    }

    public function testDefaultBundleLoading(): void
    {
        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-fontawesome"', $styles);
        $this->assertStringContainsString('id="style-outfit"', $styles);
        $this->assertStringContainsString('id="style-theme_core"', $styles);
        $this->assertStringContainsString('id="style-sweetalert2"', $styles);

        $headScripts = $this->loader->renderScripts(false);
        $this->assertStringContainsString('id="script-sweetalert2_js"', $headScripts);

        $footerScripts = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-theme_app_js"', $footerScripts);
    }

    public function testParameterDrivenLoading(): void
    {
        $this->loader->clear();
        $this->loader->load(['fontawesome', 'inter']);

        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-fontawesome"', $styles);
        $this->assertStringContainsString('id="style-inter"', $styles);
        $this->assertStringNotContainsString('id="style-outfit"', $styles);
    }

    public function testCustomAssetRegistration(): void
    {
        $this->loader->clear();
        $this->loader->register('custom_css', 'https://example.com/custom.css', 'css');
        $this->loader->register('custom_js', 'https://example.com/custom.js', 'js', ['defer' => 'defer'], true);

        $this->loader->enqueue('custom_css');
        $this->loader->enqueue('custom_js');

        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-custom_css"', $styles);
        $this->assertStringContainsString('href="https://example.com/custom.css"', $styles);

        $scripts = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-custom_js"', $scripts);
        $this->assertStringContainsString('defer="defer"', $scripts);
    }
}
