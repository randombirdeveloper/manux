<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Exceptions\ExceptionHandler;
use App\Http\Psr7Request;
use App\Services\ThemeResolutionService;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class ErrorPageFixesTest extends TestCase
{
    public function testErrorPageJsDoesNotBindToRootHtmlAndSpecificallyTargetsButtons(): void
    {
        $jsPath = dirname(__DIR__, 2) . '/resources/assets/js/error-page.js';
        self::assertFileExists($jsPath);

        $content = (string)file_get_contents($jsPath);
        self::assertStringContainsString("document.querySelectorAll('button[data-theme-accent]')", $content);
        self::assertStringContainsString("document.querySelectorAll('button[data-theme-mode]')", $content);
        self::assertStringNotContainsString("document.querySelectorAll('[data-theme-accent]')", $content);
        self::assertStringNotContainsString("document.querySelectorAll('[data-theme-mode]')", $content);
    }

    public function testErrorPageJsDirectlyBindsCopyElements(): void
    {
        $jsPath = dirname(__DIR__, 2) . '/resources/assets/js/error-page.js';
        self::assertFileExists($jsPath);

        $content = (string)file_get_contents($jsPath);
        self::assertStringContainsString("document.getElementById('btn-copy-error')", $content);
        self::assertStringContainsString("document.getElementById('btn-copy-trace')", $content);
        self::assertStringContainsString("document.querySelectorAll('[data-copyable-card]')", $content);
        self::assertStringContainsString("btn.dataset.copiedText", $content);
    }

    public function testErrorPageJsSupportsAllAccentColorsAndParticles(): void
    {
        $jsPath = dirname(__DIR__, 2) . '/resources/assets/js/error-page.js';
        self::assertFileExists($jsPath);

        $content = (string)file_get_contents($jsPath);
        self::assertStringContainsString("'crimson', 'emerald', 'indigo', 'amber', 'cyan'", $content);
        self::assertStringContainsString("document.getElementById('particles-canvas')", $content);
        self::assertStringContainsString("document.getElementById('sakura-canvas')", $content);
        self::assertStringContainsString("animateParticles()", $content);
        self::assertStringContainsString("resizeCanvas", $content);
    }

    public function testErrorPageCssContainsRequiredStylesForCanvasAndCustomizer(): void
    {
        $cssPath = dirname(__DIR__, 2) . '/resources/assets/css/error-page.css';
        self::assertFileExists($cssPath);

        $content = (string)file_get_contents($cssPath);
        self::assertStringContainsString('#particles-canvas', $content);
        self::assertStringContainsString('#sakura-canvas', $content);
        self::assertStringContainsString('pointer-events: none;', $content);
        self::assertStringContainsString('.error-page-wrapper', $content);
        self::assertStringContainsString('.hidden {', $content);
        self::assertStringContainsString('html.accent-cyan', $content);
        self::assertStringContainsString('#theme-customizer-toggle', $content);
        self::assertStringContainsString('#theme-customizer-panel', $content);
        self::assertStringContainsString('.error-copy-btn', $content);
        self::assertStringContainsString('.error-info-card', $content);
        self::assertStringContainsString('.theme-accent-btn', $content);
        self::assertStringContainsString('[data-theme-accent="crimson"]', $content);
        self::assertStringContainsString('[data-theme-accent="emerald"]', $content);
        self::assertStringContainsString('[data-theme-accent="indigo"]', $content);
        self::assertStringContainsString('[data-theme-accent="amber"]', $content);
        self::assertStringContainsString('[data-theme-accent="cyan"]', $content);
        self::assertStringContainsString('html.light .error-card-container', $content);
        self::assertStringContainsString('.theme-switching', $content);
    }

    public function testExceptionHandlerRenders500WithSakuraCanvasAndCopyButtons(): void
    {
        $handler = new ExceptionHandler();
        $request = new Psr7Request('GET', '/test-500');
        $response = $handler->handle(new \RuntimeException('Test 500 error message'), $request);

        self::assertSame(500, $response->getStatusCode());
        $body = (string)$response->getBody();

        self::assertStringContainsString('id="sakura-canvas"', $body);
        self::assertStringContainsString('id="btn-copy-error"', $body);
        self::assertStringContainsString('id="raw-error-payload"', $body);
        self::assertStringContainsString('data-copyable-card', $body);
        self::assertStringContainsString('theme-customizer-toggle', $body);
        self::assertStringContainsString('error-copy-btn', $body);
        self::assertStringContainsString('class="card-copy-icon fa-solid fa-copy"', $body);
        self::assertStringContainsString('error-hero-watermark', $body);
        self::assertStringContainsString('id="style-error_page_css"', $body);
        self::assertStringContainsString('id="script-error_page_js"', $body);
    }

    public function testExceptionHandlerUsesMaintenanceConfigAndThemesWhenAvailable(): void
    {
        $mockMaintenance = $this->createMock(MaintenanceManagerInterface::class);
        $mockMaintenance->method('getMaintenanceConfig')->willReturn([
            'posters' => ['/custom/poster1.webp', '/custom/poster2.webp'],
            'overlay_opacity' => 0.65,
            'animation_speed' => 'slow',
            'sakura_enabled' => true,
        ]);

        $mockTheme = $this->createMock(ThemeResolutionService::class);
        $mockTheme->method('resolveTheme')->willReturn('default');
        $mockTheme->method('resolveMode')->willReturn('ocean');
        $mockTheme->method('resolveAccent')->willReturn('cyan');

        $mockSettings = $this->createMock(SettingsSchemaManager::class);

        $handler = new ExceptionHandler(
            maintenanceManager: $mockMaintenance,
            themeResolution: $mockTheme,
            settings: $mockSettings
        );
        $request = new Psr7Request('GET', '/test-500');
        $response = $handler->handle(new \RuntimeException('Custom maintenance config error'), $request);

        self::assertSame(500, $response->getStatusCode());
        $body = (string)$response->getBody();

        self::assertStringContainsString('data-overlay-opacity="0.65"', $body);
        self::assertStringContainsString('data-anim-speed="slow"', $body);
        self::assertStringContainsString('data-theme="ocean"', $body);
        self::assertStringContainsString('data-theme-accent="cyan"', $body);
        self::assertStringContainsString('/custom/poster1.webp', $body);
        self::assertStringContainsString('data-no-data-saver="true"', $body);
    }

    public function testExceptionHandlerIsResilientToMaintenanceOrThemeFailures(): void
    {
        $mockMaintenance = $this->createMock(MaintenanceManagerInterface::class);
        $mockMaintenance->method('getMaintenanceConfig')->willThrowException(new \RuntimeException('DB dead'));

        $mockTheme = $this->createMock(ThemeResolutionService::class);
        $mockTheme->method('resolveTheme')->willThrowException(new \RuntimeException('Theme dead'));

        $mockSettings = $this->createMock(SettingsSchemaManager::class);

        $handler = new ExceptionHandler(
            maintenanceManager: $mockMaintenance,
            themeResolution: $mockTheme,
            settings: $mockSettings
        );
        $request = new Psr7Request('GET', '/test-500');
        $response = $handler->handle(new \RuntimeException('Database failure occurred'), $request);

        self::assertSame(500, $response->getStatusCode());
        $body = (string)$response->getBody();

        self::assertStringContainsString('500', $body);
        self::assertStringContainsString('error-card-container', $body);
        self::assertStringContainsString('anime-bg-wall', $body);
    }

    public function testExceptionHandlerRenders403WithMaintenanceShellAndCorrectCode(): void
    {
        $handler = new ExceptionHandler();
        $request = new Psr7Request('GET', '/test-403');
        $response = $handler->handle(new \App\Exceptions\ForbiddenException('Access denied test message'), $request);

        self::assertSame(403, $response->getStatusCode());
        $body = (string)$response->getBody();

        self::assertStringContainsString('403', $body);
        self::assertStringContainsString('id="sakura-canvas"', $body);
        self::assertStringContainsString('id="anime-bg-wall"', $body);
        self::assertStringContainsString('data-no-data-saver="true"', $body);
        self::assertStringContainsString('data-theme-customizer-toggle', $body);
        self::assertStringContainsString('error-hero-watermark', $body);
        self::assertStringContainsString('data-error-action="back"', $body);
    }

    public function testExceptionHandlerRenders404WithSearchFormAndNavigationCards(): void
    {
        $handler = new ExceptionHandler();
        $request = new Psr7Request('GET', '/test-404');
        $response = $handler->handle(new \App\Exceptions\NotFoundException('Not found test message'), $request);

        self::assertSame(404, $response->getStatusCode());
        $body = (string)$response->getBody();

        self::assertStringContainsString('404', $body);
        self::assertStringContainsString('id="sakura-canvas"', $body);
        self::assertStringContainsString('id="anime-bg-wall"', $body);
        self::assertStringContainsString('notfound-search-form', $body);
        self::assertStringContainsString('notfound-nav-grid', $body);
        self::assertStringContainsString('data-no-data-saver="true"', $body);
        self::assertStringContainsString('data-theme-customizer-toggle', $body);
        self::assertStringContainsString('error-hero-watermark', $body);
        self::assertStringContainsString('data-error-action="back"', $body);
    }

    public function testAdmin404RemainsAdminDesignAndPreservesDashboardLink(): void
    {
        $handler = new ExceptionHandler();
        $request = new Psr7Request('GET', '/admin/non-existent-page');
        $response = $handler->handle(new \App\Exceptions\NotFoundException('Admin route missing'), $request);

        self::assertSame(404, $response->getStatusCode());
        $body = (string)$response->getBody();

        self::assertStringContainsString('404', $body);
        self::assertStringNotContainsString('id="anime-bg-wall"', $body);
        self::assertStringNotContainsString('id="sakura-canvas"', $body);
        self::assertStringContainsString('bg-brand-600', $body);
    }

    public function testExceptionHandlerResilienceOn403And404WhenDependenciesFail(): void
    {
        $mockMaintenance = $this->createMock(MaintenanceManagerInterface::class);
        $mockMaintenance->method('getMaintenanceConfig')->willThrowException(new \RuntimeException('Maintenance service dead'));

        $mockTheme = $this->createMock(ThemeResolutionService::class);
        $mockTheme->method('resolveTheme')->willThrowException(new \RuntimeException('Theme dead'));

        $mockSettings = $this->createMock(SettingsSchemaManager::class);

        $handler = new ExceptionHandler(
            maintenanceManager: $mockMaintenance,
            themeResolution: $mockTheme,
            settings: $mockSettings
        );

        $res403 = $handler->handle(new \App\Exceptions\ForbiddenException('Auth failed'), new Psr7Request('GET', '/test-403'));
        self::assertSame(403, $res403->getStatusCode());
        $body403 = (string)$res403->getBody();
        self::assertStringContainsString('403', $body403);
        self::assertStringContainsString('anime-bg-wall', $body403);

        $res404 = $handler->handle(new \App\Exceptions\NotFoundException('Missing'), new Psr7Request('GET', '/test-404'));
        self::assertSame(404, $res404->getStatusCode());
        $body404 = (string)$res404->getBody();
        self::assertStringContainsString('404', $body404);
        self::assertStringContainsString('anime-bg-wall', $body404);
    }

    public function testErrorPageSourceFilesContainNoComments(): void
    {
        $files = [
            dirname(__DIR__, 2) . '/resources/assets/js/error-page.js',
            dirname(__DIR__, 2) . '/resources/assets/css/error-page.css',
            dirname(__DIR__, 2) . '/themes/default/errors/500.twig',
            dirname(__DIR__, 2) . '/themes/default/errors/404.twig',
            dirname(__DIR__, 2) . '/themes/default/errors/403.twig',
            dirname(__DIR__, 2) . '/app/View/Presenters/ErrorPagePresenter.php',
        ];

        foreach ($files as $file) {
            $isCss = str_ends_with($file, '.css');
            $lines = file($file, FILE_IGNORE_NEW_LINES);
            foreach ($lines as $index => $line) {
                $trimmed = trim($line);
                if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/*') || str_starts_with($trimmed, '* ') || (!$isCss && str_starts_with($trimmed, '#'))) {
                    self::fail("Comment found in {$file} at line " . ($index + 1) . ": {$trimmed}");
                }
            }
        }

        self::assertTrue(true);
    }
}
