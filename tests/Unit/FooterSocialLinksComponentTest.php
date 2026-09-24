<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Admin\Social\SocialLinkService;
use App\Settings\SettingsSchemaManager;
use App\View\Components\FooterSocialLinksComponent;
use PHPUnit\Framework\TestCase;

class FooterSocialLinksComponentTest extends TestCase
{
    private SocialLinkService $socialService;
    private FooterSocialLinksComponent $component;

    protected function setUp(): void
    {
        parent::setUp();

        SettingsSchemaManager::$dbCache = [
            'social_links_data' => json_encode([
                ['id' => 's1', 'platform' => 'github', 'url' => 'https://github.com/test', 'sort_order' => 1, 'is_active' => true],
                ['id' => 's2', 'platform' => 'x', 'url' => 'https://x.com/test', 'sort_order' => 2, 'is_active' => true],
                ['id' => 's3', 'platform' => 'youtube', 'url' => 'https://youtube.com/test', 'sort_order' => 3, 'is_active' => false],
            ]),
        ];

        $settingsManager = new SettingsSchemaManager();
        $this->socialService = new SocialLinkService($settingsManager);
        $this->component = new FooterSocialLinksComponent($this->socialService);
    }

    protected function tearDown(): void
    {
        SettingsSchemaManager::$dbCache = null;
        parent::tearDown();
    }

    public function testMetadataAndProps(): void
    {
        $this->assertSame('footer-social-links', $this->component->getName());
        $this->assertSame('footer', $this->component->getCategory());
        $this->assertSame('fa-share-nodes', $this->component->getIcon());

        $editable = $this->component->getEditableProps();
        $this->assertSame('boolean', $editable['show_icons']);
        $this->assertSame('select:sm,md,lg', $editable['icon_size']);
        $this->assertSame('sortable-list', $editable['links_order']);
    }

    public function testRenderActiveLinks(): void
    {
        $html = $this->component->render();

        $this->assertStringContainsString('footer-social-links', $html);
        $this->assertStringContainsString('https://github.com/test', $html);
        $this->assertStringContainsString('https://x.com/test', $html);
        $this->assertStringNotContainsString('https://youtube.com/test', $html);
    }

    public function testRenderRespectsCustomOrder(): void
    {
        $html = $this->component->render([
            'links_order' => ['s2', 's1'],
        ]);

        $posGithub = strpos($html, 'https://github.com/test');
        $posX = strpos($html, 'https://x.com/test');

        $this->assertTrue($posX < $posGithub);
    }

    public function testRenderHiddenWhenShowIconsFalse(): void
    {
        $html = $this->component->render(['show_icons' => false]);
        $this->assertSame('', $html);
    }

    public function testRenderIconSizes(): void
    {
        $smallHtml = $this->component->render(['icon_size' => 'sm']);
        $this->assertStringContainsString('w-7 h-7 text-xs', $smallHtml);

        $largeHtml = $this->component->render(['icon_size' => 'lg']);
        $this->assertStringContainsString('w-10 h-10 text-base', $largeHtml);
    }
}
