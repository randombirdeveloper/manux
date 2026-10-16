<?php

declare(strict_types=1);

namespace Tests\Integration\Theme;

use App\View\ThemeManager;
use App\View\Theme\ThemeInheritanceResolver;
use PHPUnit\Framework\TestCase;

final class ThemeIndependenceTest extends TestCase
{
    public function testZenithThemeUsesTheV5BaseContract(): void
    {
        $manager = new ThemeManager('zenith');
        $this->assertSame('zenith', $manager->getActiveTheme());
        $this->assertSame('default', $manager->getParentTheme('zenith'));
        $this->assertSame('zenith', $manager->getThemeManifest('zenith')?->slug);
    }

    public function testZenithThemeFallsBackToTheDefaultTemplateContract(): void
    {
        $manager = new ThemeManager('zenith');
        $resolved = $manager->resolveTemplate('threads/index');
        $this->assertStringContainsString('themes/default', $resolved);
    }

    public function testLightThemeFallsBackToExplicitParentDefault(): void
    {
        $manager = new ThemeManager('light');
        $this->assertSame('default', $manager->getParentTheme('light'));

        $resolved = $manager->resolveTemplate('layouts/main');
        $this->assertStringContainsString('themes/default/layouts/main.twig', $resolved);
    }

    public function testLegacyThemeWithoutV5ContractIsUnavailable(): void
    {
        $tempThemes = sys_get_temp_dir() . '/theme_v5_test_' . uniqid('', true);
        mkdir($tempThemes . '/legacy', 0777, true);
        file_put_contents($tempThemes . '/legacy/extension.json', json_encode(['type' => 'theme', 'theme' => ['slug' => 'legacy']]));

        try {
            $manager = new ThemeManager('legacy', $tempThemes);
            $this->assertNull($manager->getThemeManifest('legacy'));
        } finally {
            unlink($tempThemes . '/legacy/extension.json');
            rmdir($tempThemes . '/legacy');
            rmdir($tempThemes);
        }
    }
}
