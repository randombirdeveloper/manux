<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Exceptions\ExceptionHandler;
use App\Http\Psr7Request;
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
        self::assertStringContainsString("animateParticles()", $content);
        self::assertStringContainsString("resizeCanvas", $content);
    }

    public function testErrorPageCssContainsRequiredStylesForCanvasAndCustomizer(): void
    {
        $cssPath = dirname(__DIR__, 2) . '/resources/assets/css/error-page.css';
        self::assertFileExists($cssPath);

        $content = (string)file_get_contents($cssPath);
        self::assertStringContainsString('#particles-canvas {', $content);
        self::assertStringContainsString('pointer-events: none;', $content);
        self::assertStringContainsString('.error-page-wrapper {', $content);
        self::assertStringContainsString('.hidden {', $content);
        self::assertStringContainsString('html.accent-cyan {', $content);
        self::assertStringContainsString('#theme-customizer-toggle {', $content);
        self::assertStringContainsString('#theme-customizer-panel {', $content);
        self::assertStringContainsString('.error-copy-btn', $content);
        self::assertStringContainsString('.error-info-card', $content);
        self::assertStringContainsString('.theme-customizer-grid-5', $content);
        self::assertStringContainsString('.theme-accent-btn', $content);
        self::assertStringContainsString('[data-theme-accent="crimson"]', $content);
        self::assertStringContainsString('[data-theme-accent="emerald"]', $content);
        self::assertStringContainsString('[data-theme-accent="indigo"]', $content);
        self::assertStringContainsString('[data-theme-accent="amber"]', $content);
        self::assertStringContainsString('[data-theme-accent="cyan"]', $content);
        self::assertStringContainsString('html.light .error-card-container', $content);
        self::assertStringContainsString('.theme-switching', $content);
    }

    public function testExceptionHandlerRenders500WithParticlesAndCopyButtons(): void
    {
        $handler = new ExceptionHandler();
        $request = new Psr7Request('GET', '/test-500');
        $response = $handler->handle(new \RuntimeException('Test 500 error message'), $request);

        self::assertSame(500, $response->getStatusCode());
        $body = (string)$response->getBody();

        self::assertStringContainsString('id="particles-canvas"', $body);
        self::assertStringContainsString('id="btn-copy-error"', $body);
        self::assertStringContainsString('id="raw-error-payload"', $body);
        self::assertStringContainsString('data-copyable-card', $body);
        self::assertStringContainsString('theme-customizer-toggle', $body);
        self::assertStringContainsString('error-copy-btn', $body);
        self::assertStringContainsString('class="card-copy-icon fa-solid fa-copy"', $body);
    }

    public function testErrorPageSourceFilesContainNoComments(): void
    {
        $files = [
            dirname(__DIR__, 2) . '/resources/assets/js/error-page.js',
            dirname(__DIR__, 2) . '/resources/assets/css/error-page.css',
            dirname(__DIR__, 2) . '/themes/default/errors/500.php',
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
