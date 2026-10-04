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

        $cssContent = $this->loadCssContent($cssPath);

        $this->assertStringContainsString('width: 32px;', $cssContent);
        $this->assertStringContainsString("'Outfit'", $cssContent);
        $this->assertStringContainsString('font-size: 11.5px;', $cssContent);
        $this->assertStringContainsString('white-space: nowrap;', $cssContent);
        $this->assertStringContainsString('overflow: hidden;', $cssContent);
        $this->assertStringContainsString('text-overflow: ellipsis;', $cssContent);
        $this->assertStringContainsString('.postbit__meta-val.font-mono', $cssContent);
    }

    private function loadCssContent(string $path): string
    {
        if (!file_exists($path)) {
            return '';
        }
        $content = (string)file_get_contents($path);
        $dir = dirname($path);
        if (preg_match_all('/@import\s+(?:url\()?[\'"]?([^\'")]+)[\'"]?\)?\s*;/i', $content, $matches)) {
            foreach ($matches[1] as $import) {
                $resolved = $dir . '/' . $import;
                if (file_exists($resolved)) {
                    $content .= "\n" . $this->loadCssContent($resolved);
                }
            }
        }
        return $content;
    }

    public function testPostbitTemplateIncludesTitleTooltipForJoinDate(): void
    {
        $templatePath = dirname(__DIR__, 3) . '/themes/default/partials/postbit.php';
        $sidebarPath = dirname(__DIR__, 3) . '/themes/default/partials/postbit/author-sidebar.php';
        $this->assertFileExists($templatePath);

        $templateContent = (string)file_get_contents($templatePath);
        if (file_exists($sidebarPath)) {
            $templateContent .= (string)file_get_contents($sidebarPath);
        }

        $this->assertStringContainsString('<dd class="postbit__meta-val" title="<?= sanitize($authorJoinedFormatted) ?>"><?= sanitize($authorJoinedFormatted) ?></dd>', $templateContent);
    }
}
