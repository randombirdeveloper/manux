<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\PageBuilder\PageBuilderRenderer;
use PHPUnit\Framework\TestCase;

final class PageBuilderRendererCommunityPositionTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_COOKIE['community_layout_position']);
        parent::tearDown();
    }

    public function testFallbackReturnsSideWhenNothingIsConfigured(): void
    {
        $resolved = PageBuilderRenderer::resolveCommunityPosition([]);
        $this->assertSame('side', $resolved);
    }

    public function testLayoutSettingsCommunityPositionIsRespected(): void
    {
        $layoutData = [
            'settings' => [
                'community_position' => 'bottom',
            ],
        ];

        $resolved = PageBuilderRenderer::resolveCommunityPosition($layoutData);
        $this->assertSame('bottom', $resolved);
    }

    public function testLayoutSettingsCommunityLayoutPositionAlternativeKeyIsRespected(): void
    {
        $layoutData = [
            'settings' => [
                'community_layout_position' => 'bottom',
            ],
        ];

        $resolved = PageBuilderRenderer::resolveCommunityPosition($layoutData);
        $this->assertSame('bottom', $resolved);
    }

    public function testContextDataOverridesLayoutSettings(): void
    {
        $layoutData = [
            'settings' => [
                'community_position' => 'bottom',
            ],
        ];
        $contextData = [
            'community_position' => 'side',
        ];

        $resolved = PageBuilderRenderer::resolveCommunityPosition($layoutData, $contextData);
        $this->assertSame('side', $resolved);
    }

    public function testCookieOverridesBothContextAndLayoutSettings(): void
    {
        $_COOKIE['community_layout_position'] = 'bottom';

        $layoutData = [
            'settings' => [
                'community_position' => 'side',
            ],
        ];
        $contextData = [
            'community_position' => 'side',
        ];

        $resolved = PageBuilderRenderer::resolveCommunityPosition($layoutData, $contextData);
        $this->assertSame('bottom', $resolved);
    }

    public function testInvalidCookieIgnoredAndFallsBackToLayoutSettings(): void
    {
        $_COOKIE['community_layout_position'] = 'invalid_position';

        $layoutData = [
            'settings' => [
                'community_position' => 'bottom',
            ],
        ];

        $resolved = PageBuilderRenderer::resolveCommunityPosition($layoutData);
        $this->assertSame('bottom', $resolved);
    }
}
