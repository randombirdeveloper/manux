<?php

declare(strict_types=1);

namespace Tests\Integration\View;

use PHPUnit\Framework\TestCase;

final class PostbitMetadataRenderingTest extends TestCase
{
    public function testPostbitCssContainsOptimizedTrapezoidAndOutfitFont(): void
    {
        $cssPath = dirname(__DIR__, 3) . '/themes/default/assets/css/postbit.css';
        $this->assertFileExists($cssPath);

        $cssContent = (string)file_get_contents($cssPath);

        $this->assertStringContainsString('width: 32px;', $cssContent);
        $this->assertStringContainsString("'Outfit'", $cssContent);
        $this->assertStringContainsString('font-size: 11.5px;', $cssContent);
        $this->assertStringContainsString('white-space: nowrap;', $cssContent);
        $this->assertStringContainsString('overflow: hidden;', $cssContent);
        $this->assertStringContainsString('text-overflow: ellipsis;', $cssContent);
        $this->assertStringContainsString('.postbit__meta-val.font-mono', $cssContent);
    }

    public function testPostbitTemplateIncludesTitleTooltipForJoinDate(): void
    {
        $templatePath = dirname(__DIR__, 3) . '/themes/default/partials/postbit.php';
        $this->assertFileExists($templatePath);

        $templateContent = (string)file_get_contents($templatePath);

        $this->assertStringContainsString('<dd class="postbit__meta-val" title="<?= sanitize($authorJoinedFormatted) ?>"><?= sanitize($authorJoinedFormatted) ?></dd>', $templateContent);
    }
}
