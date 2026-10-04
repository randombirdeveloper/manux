<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class LiveDesignerMonolithTest extends TestCase
{
    public function testBuildTokensScriptExistsAndProducesValidTokens(): void
    {
        $scriptPath = dirname(__DIR__, 2) . '/scripts/build-tokens.js';
        self::assertFileExists($scriptPath);

        $tokensJsonPath = dirname(__DIR__, 2) . '/themes/default/assets/tokens.json';
        if (!file_exists($tokensJsonPath)) {
            shell_exec('node ' . escapeshellarg($scriptPath));
        }

        self::assertFileExists($tokensJsonPath);
        $content = (string)file_get_contents($tokensJsonPath);
        $decoded = json_decode($content, true);

        self::assertIsArray($decoded);
        self::assertArrayHasKey('colors', $decoded);
        self::assertArrayHasKey('spacing', $decoded);
        self::assertArrayHasKey('typography', $decoded);
        self::assertNotEmpty($decoded['colors']);
    }

    public function testLiveDesignerAssetsExist(): void
    {
        $liveDesignerPath = dirname(__DIR__, 2) . '/themes/default/assets/js/builder/live-designer.js';
        self::assertFileExists($liveDesignerPath);

        $content = (string)file_get_contents($liveDesignerPath);
        self::assertStringContainsString('LiveDesigner', $content);

        $themeCustomizerPath = dirname(__DIR__, 2) . '/resources/assets/js/theme-customizer.js';
        self::assertFileExists($themeCustomizerPath);

        $customizerContent = (string)file_get_contents($themeCustomizerPath);
        self::assertStringContainsString('ThemeManager', $customizerContent);
    }
}
