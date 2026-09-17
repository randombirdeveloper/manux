<?php

declare(strict_types=1);

namespace Tests\Integration\Theme;

use App\View\ThemeManager;
use App\View\Theme\ThemeInheritanceResolver;
use PHPUnit\Framework\TestCase;

final class ThemeIndependenceTest extends TestCase
{
    public function testZenithThemeResolvesIndependentlyWithoutParentFallback(): void
    {
        $manager = new ThemeManager('zenith');
        $this->assertSame('zenith', $manager->getActiveTheme());
        $this->assertNull($manager->getParentTheme('zenith'));

        $layout = $manager->resolveTemplate('layouts/main');
        $this->assertStringContainsString('themes/zenith/layouts/main.php', $layout);

        $threads = $manager->resolveTemplate('threads/index');
        $this->assertStringContainsString('themes/zenith/threads/index.php', $threads);
    }

    public function testZenithThemeDoesNotFallBackToDefaultWhenTemplateMissing(): void
    {
        $manager = new ThemeManager('zenith');
        $resolved = $manager->resolveTemplate('non_existent_zenith_template');
        $this->assertStringNotContainsString('themes/default', $resolved);
    }

    public function testLightThemeFallsBackToExplicitParentDefault(): void
    {
        $manager = new ThemeManager('light');
        $this->assertSame('default', $manager->getParentTheme('light'));

        $resolved = $manager->resolveTemplate('layouts/main');
        $this->assertStringContainsString('themes/default/layouts/main.php', $resolved);
    }

    public function testInheritanceResolverPreventsInfiniteCycles(): void
    {
        $tempThemes = sys_get_temp_dir() . '/theme_cycle_test_' . uniqid('', true);
        mkdir($tempThemes . '/theme_a', 0777, true);
        mkdir($tempThemes . '/theme_b', 0777, true);

        file_put_contents($tempThemes . '/theme_a/theme.json', json_encode(['parent' => 'theme_b']));
        file_put_contents($tempThemes . '/theme_b/theme.json', json_encode(['parent' => 'theme_a']));
        file_put_contents($tempThemes . '/theme_b/test.php', '<?php echo "B";');

        try {
            $manager = new ThemeManager('theme_a', $tempThemes);
            $resolved = $manager->resolveTemplate('test');
            $this->assertSame($tempThemes . '/theme_b/test.php', $resolved);
        } finally {
            unlink($tempThemes . '/theme_a/theme.json');
            unlink($tempThemes . '/theme_b/theme.json');
            unlink($tempThemes . '/theme_b/test.php');
            rmdir($tempThemes . '/theme_a');
            rmdir($tempThemes . '/theme_b');
            rmdir($tempThemes);
        }
    }
}
