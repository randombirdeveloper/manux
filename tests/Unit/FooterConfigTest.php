<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Theme\FooterConfig;
use PHPUnit\Framework\TestCase;

final class FooterConfigTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        FooterConfig::reset();
    }

    protected function tearDown(): void
    {
        FooterConfig::reset();
        parent::tearDown();
    }

    public function testSingletonInstanceReturnsSameObject(): void
    {
        $instance1 = FooterConfig::getInstance();
        $instance2 = FooterConfig::getInstance();

        $this->assertSame($instance1, $instance2);
    }

    public function testGetNavigationSectionsReturnsSectionsWithExpectedStructure(): void
    {
        $config = FooterConfig::getInstance();
        $sections = $config->getNavigationSections('tr');

        $this->assertIsArray($sections);
        $this->assertArrayHasKey('community', $sections);
        $this->assertArrayHasKey('explore', $sections);

        $community = $sections['community'];
        $this->assertSame('community', $community['key']);
        $this->assertSame('community-links', $community['shell_col']);
        $this->assertSame('theme.footer.community', $community['title_key']);
        $this->assertIsArray($community['links']);
        $this->assertNotEmpty($community['links']);

        $firstLink = $community['links'][0];
        $this->assertArrayHasKey('key', $firstLink);
        $this->assertArrayHasKey('label_key', $firstLink);
        $this->assertArrayHasKey('url', $firstLink);
        $this->assertArrayHasKey('icon', $firstLink);
    }

    public function testRenderLinkProducesValidAnchorMarkup(): void
    {
        $config = FooterConfig::getInstance();
        $link = [
            'key' => 'home',
            'label_key' => 'theme.sidebar_nav.home',
            'url' => '/forum',
            'icon' => 'fa-house',
        ];

        $html = $config->renderLink($link);

        $this->assertStringContainsString('<a href=', $html);
        $this->assertStringContainsString('class=\'footer-nav-link\'', $html);
        $this->assertStringContainsString('fa-house', $html);
        $this->assertStringContainsString('footer-nav-link__icon', $html);
    }

    public function testFooterConfigHelperReturnsInstance(): void
    {
        $helperResult = footer_config();
        $this->assertInstanceOf(FooterConfig::class, $helperResult);
    }
}
