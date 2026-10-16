<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use App\View\ViewRenderer;
use PHPUnit\Framework\TestCase;

final class FileLoaderTest extends TestCase
{
    public function testRegisteredAliasesResolveToCorrectPaths(): void
    {
        self::assertTrue(FileLoader::has('bootstrap.app'));
        self::assertTrue(FileLoader::has('routes.web'));
        self::assertTrue(FileLoader::has('routes.api'));
        self::assertTrue(FileLoader::has('theme.default.breadcrumbs'));

        self::assertSame(Path::base('bootstrap/app.php'), FileLoader::path('bootstrap.app'));
        self::assertSame(Path::base('routes/web.php'), FileLoader::path('routes.web'));
        self::assertSame(Path::base('routes/api.php'), FileLoader::path('routes.api'));
        self::assertSame(Path::base('themes/default/partials/breadcrumbs.twig'), FileLoader::path('theme.default.breadcrumbs'));
    }

    public function testNonAliasFallsBackToDirectPath(): void
    {
        $custom = 'custom/file.php';
        self::assertSame(Path::base($custom), FileLoader::path($custom));
    }

    public function testDynamicRegistration(): void
    {
        FileLoader::register('test.dummy_alias', 'storage/dummy.txt');
        self::assertTrue(FileLoader::has('test.dummy_alias'));
        self::assertSame(Path::base('storage/dummy.txt'), FileLoader::path('test.dummy_alias'));
    }

    public function testLoadReturnsFileContents(): void
    {
        $config = FileLoader::load('routes.registry');
        self::assertIsArray($config);
    }

    public function testViewRendererSupportsConfigKeys(): void
    {
        $rendered = ViewRenderer::capture('theme.default.breadcrumbs', [
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Test', 'url' => ''],
            ],
        ]);

        self::assertStringContainsString('Home', $rendered);
        self::assertStringContainsString('Test', $rendered);
    }

    public function testCaptureAndIncludeViaFileLoader(): void
    {
        $rendered = FileLoader::capture('theme.default.breadcrumbs', [
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => '/admin'],
                ['label' => 'Settings', 'url' => '/admin/settings'],
            ],
        ]);

        self::assertStringContainsString('Dashboard', $rendered);
        self::assertStringContainsString('Settings', $rendered);

        ob_start();
        FileLoader::include('theme.default.breadcrumbs', [
            'breadcrumbs' => [
                ['label' => 'Forum', 'url' => '/'],
            ],
        ]);
        $included = (string)ob_get_clean();

        self::assertStringContainsString('Forum', $included);
    }

    public function testLoadExtractsVariablesInScope(): void
    {
        $tmpFile = sys_get_temp_dir() . '/file_loader_var_test_' . uniqid() . '.php';
        $tmpFileOnce = sys_get_temp_dir() . '/file_loader_once_test_' . uniqid() . '.php';
        file_put_contents($tmpFile, '<?php return isset($injectedVar) ? $injectedVar * 2 : 0;');
        file_put_contents($tmpFileOnce, '<?php return isset($injectedVar) ? $injectedVar * 2 : 0;');

        try {
            $result = FileLoader::load($tmpFile, ['injectedVar' => 21]);
            self::assertSame(42, $result);

            $required = FileLoader::require($tmpFile, ['injectedVar' => 50]);
            self::assertSame(100, $required);

            $once = FileLoader::requireOnce($tmpFileOnce, ['injectedVar' => 7]);
            self::assertSame(14, $once);

            $secondOnce = FileLoader::requireOnce($tmpFileOnce, ['injectedVar' => 7]);
            self::assertTrue($secondOnce === true || $secondOnce === 14);
        } finally {
            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }
            if (file_exists($tmpFileOnce)) {
                unlink($tmpFileOnce);
            }
        }
    }

    public function testNewlyRegisteredConfigAliasesResolve(): void
    {
        self::assertTrue(FileLoader::has('config.providers'));
        self::assertTrue(FileLoader::has('config.security'));
        self::assertTrue(FileLoader::has('config.cors'));
        self::assertTrue(FileLoader::has('config.tenancy'));
        self::assertTrue(FileLoader::has('database.migration_checksums'));
        self::assertTrue(FileLoader::has('theme.default.navigation_sidebar'));

        self::assertSame(Path::base('config/providers.php'), FileLoader::path('config.providers'));
        self::assertSame(Path::base('config/security.php'), FileLoader::path('config.security'));
        self::assertSame(Path::base('database/migration-checksums.php'), FileLoader::path('database.migration_checksums'));
    }
}
