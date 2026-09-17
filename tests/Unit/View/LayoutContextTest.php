<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\View\LayoutContext;
use PHPUnit\Framework\TestCase;

final class LayoutContextTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        LayoutContext::clear();
    }

    protected function tearDown(): void
    {
        LayoutContext::clear();
        parent::tearDown();
    }

    public function testPushPopAndGetContent(): void
    {
        $this->assertFalse(LayoutContext::has());
        $this->assertSame('', LayoutContext::get());

        LayoutContext::push('<p>Hello World</p>');
        $this->assertTrue(LayoutContext::has());
        $this->assertSame('<p>Hello World</p>', LayoutContext::get());

        $popped = LayoutContext::pop();
        $this->assertSame('<p>Hello World</p>', $popped);
        $this->assertFalse(LayoutContext::has());
    }

    public function testDefaultFallbackWhenEmpty(): void
    {
        $this->assertSame('fallback-text', LayoutContext::get('fallback-text'));

        LayoutContext::push('real-content');
        $this->assertSame('real-content', LayoutContext::get('fallback-text'));

        LayoutContext::pop();
        $this->assertSame('fallback-text', LayoutContext::get('fallback-text'));
    }

    public function testNestedLayoutStackIntegrity(): void
    {
        $tabHtml = '<div class="tab-content">User Profile Details</div>';
        LayoutContext::push($tabHtml);

        $this->assertSame($tabHtml, LayoutContext::get());

        $profileLayoutHtml = '<div class="profile-wrapper">' . LayoutContext::get() . '</div>';
        LayoutContext::push($profileLayoutHtml);

        $this->assertSame($profileLayoutHtml, LayoutContext::get());

        $poppedProfile = LayoutContext::pop();
        $this->assertSame($profileLayoutHtml, $poppedProfile);

        $this->assertSame($tabHtml, LayoutContext::get());

        $poppedTab = LayoutContext::pop();
        $this->assertSame($tabHtml, $poppedTab);

        $this->assertFalse(LayoutContext::has());
    }

    public function testSectionCaptureAndRender(): void
    {
        $this->assertFalse(LayoutContext::hasSection('scripts'));
        $this->assertSame('', LayoutContext::getSection('scripts'));

        LayoutContext::startSection('scripts');
        echo '<script src="/assets/app.js"></script>';
        LayoutContext::endSection();

        $this->assertTrue(LayoutContext::hasSection('scripts'));
        $this->assertSame('<script src="/assets/app.js"></script>', LayoutContext::getSection('scripts'));

        $this->assertFalse(LayoutContext::hasSection('unknown'));
        $this->assertSame('default-val', LayoutContext::getSection('unknown', 'default-val'));
    }

    public function testGlobalHelperFunctions(): void
    {
        $this->assertFalse(has_content());

        LayoutContext::push('<main>Article Body</main>');

        $this->assertTrue(has_content());
        $this->assertSame('<main>Article Body</main>', render_content());
        $this->assertSame('<main>Article Body</main>', layout_content());

        ob_start();
        load_content();
        $output = ob_get_clean();
        $this->assertSame('<main>Article Body</main>', $output);

        LayoutContext::pop();

        ob_start();
        load_content('<em>Fallback</em>');
        $fallbackOutput = ob_get_clean();
        $this->assertSame('<em>Fallback</em>', $fallbackOutput);

        start_section('head');
        echo '<meta name="custom" content="test">';
        end_section();

        $this->assertTrue(has_section('head'));
        $this->assertSame('<meta name="custom" content="test">', render_section('head'));

        ob_start();
        load_section('head');
        $sectionOutput = ob_get_clean();
        $this->assertSame('<meta name="custom" content="test">', $sectionOutput);
    }
}
