<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\View\Theme\ThemeManifest;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ThemeV5BoundaryTest extends TestCase
{
    public function testInstalledThemesFollowTheV5Contract(): void
    {
        $root = dirname(__DIR__, 2) . '/themes';
        $directories = glob($root . '/*', GLOB_ONLYDIR) ?: [];
        self::assertNotEmpty($directories);

        foreach ($directories as $directory) {
            $manifest = ThemeManifest::fromDirectory($directory);
            self::assertSame(ThemeManifest::ENGINE, json_decode((string)file_get_contents($directory . '/extension.json'), true)['theme']['engine']);
            if ($manifest->slug === ThemeManifest::BASE_SLUG) {
                self::assertNull($manifest->parent);
                continue;
            }

            self::assertSame(ThemeManifest::BASE_SLUG, $manifest->parent);
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    self::assertNotSame('php', strtolower($file->getExtension()), $file->getPathname());
                }
            }
        }
    }
}
