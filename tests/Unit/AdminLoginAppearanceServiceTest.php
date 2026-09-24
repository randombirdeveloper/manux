<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Admin\Theme\AdminLoginAppearanceConfig;
use App\Application\Admin\Theme\AdminLoginAppearanceService;
use App\Infrastructure\Services\AdminLoginPosterStorage;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class AdminLoginAppearanceServiceTest extends TestCase
{
    private AdminLoginAppearanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $settings = new SettingsSchemaManager();
        $posterStorage = new AdminLoginPosterStorage();
        $this->service = new AdminLoginAppearanceService($settings, $posterStorage);
    }

    public function testGetConfigReturnsValidDefaults(): void
    {
        $config = $this->service->getConfig();
        $this->assertInstanceOf(AdminLoginAppearanceConfig::class, $config);
        $this->assertContains($config->themeMode, ['dark', 'light', 'midnight', 'ocean']);
        $this->assertContains($config->themeAccent, ['crimson', 'emerald', 'indigo', 'amber', 'cyan']);
        $this->assertGreaterThanOrEqual(400, $config->cardWidth);
        $this->assertLessThanOrEqual(520, $config->cardWidth);
        $this->assertGreaterThanOrEqual(40, $config->overlayOpacity);
        $this->assertLessThanOrEqual(95, $config->overlayOpacity);
        $this->assertContains($config->animationSpeed, ['slow', 'normal', 'fast']);
        $this->assertTrue($config->sakuraEnabled);
    }

    public function testUpdateConfigNormalizesValues(): void
    {
        $updated = $this->service->updateConfig([
            'theme_mode' => 'midnight',
            'theme_accent' => 'emerald',
            'card_width' => 480,
            'card_surface' => 'opaque',
            'card_corners' => 'soft',
            'background_type' => 'auto',
            'overlay_opacity' => 90,
            'animation_speed' => 'fast',
            'sakura_enabled' => false,
        ]);

        $this->assertSame('midnight', $updated->themeMode);
        $this->assertSame('emerald', $updated->themeAccent);
        $this->assertSame(480, $updated->cardWidth);
        $this->assertSame('opaque', $updated->cardSurface);
        $this->assertSame('soft', $updated->cardCorners);
        $this->assertSame('auto', $updated->backgroundType);
        $this->assertSame(90, $updated->overlayOpacity);
        $this->assertSame('fast', $updated->animationSpeed);
        $this->assertFalse($updated->sakuraEnabled);
    }

    public function testResetToDefaultsRestoresInitialState(): void
    {
        $this->service->updateConfig([
            'theme_mode' => 'ocean',
            'theme_accent' => 'amber',
            'card_width' => 500,
            'background_type' => 'solid',
            'sakura_enabled' => false,
        ]);

        $reset = $this->service->resetToDefaults();
        $this->assertSame('dark', $reset->themeMode);
        $this->assertSame('crimson', $reset->themeAccent);
        $this->assertSame(AdminLoginAppearanceConfig::DEFAULT_CARD_WIDTH, $reset->cardWidth);
        $this->assertSame('moving_posters', $reset->backgroundType);
        $this->assertTrue($reset->sakuraEnabled);
    }

    public function testGetPresentationDataProvidesTracks(): void
    {
        $presentation = $this->service->getPresentationData();

        $this->assertArrayHasKey('config', $presentation);
        $this->assertArrayHasKey('effective_bg_type', $presentation);
        $this->assertArrayHasKey('sakura_enabled', $presentation);
        $this->assertArrayHasKey('poster_tracks', $presentation);

        $this->assertCount(4, $presentation['poster_tracks']);
        foreach ($presentation['poster_tracks'] as $track) {
            $this->assertArrayHasKey('class', $track);
            $this->assertArrayHasKey('items', $track);
            $this->assertIsArray($track['items']);
            $this->assertLessThanOrEqual(24, count($track['items']));
        }
        $this->assertTrue($presentation['sakura_enabled']);
    }
}
