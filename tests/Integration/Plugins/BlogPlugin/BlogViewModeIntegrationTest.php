<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\BlogPlugin;

use PHPUnit\Framework\TestCase;

final class BlogViewModeIntegrationTest extends TestCase
{
    public function testViewTemplateContainsLayoutModeSlotsAndAttributes(): void
    {
        $viewFile = dirname(__DIR__, 4) . '/app/Plugins/BlogPlugin/Resources/views/frontend/index.php';
        self::assertFileExists($viewFile);

        $content = (string)file_get_contents($viewFile);

        self::assertStringContainsString('data-layout-mode="<?= sanitize($layoutMode) ?>"', $content);
        self::assertStringContainsString('blog-view-toggle', $content);
        self::assertStringContainsString('data-blog-view-mode="top"', $content);
        self::assertStringContainsString('data-blog-view-mode="sidebar"', $content);
        self::assertStringContainsString('aria-pressed="<?= $layoutMode === \'top\' ? \'true\' : \'false\' ?>"', $content);
        self::assertStringContainsString('aria-pressed="<?= $layoutMode === \'sidebar\' ? \'true\' : \'false\' ?>"', $content);
        self::assertStringContainsString('id="blog-filters-top-slot"', $content);
        self::assertStringContainsString('id="blog-sidebar-slot"', $content);
        self::assertStringContainsString('id="blog-widgets-bottom-slot"', $content);
        self::assertStringContainsString('id="blog-filter-form"', $content);
        self::assertStringContainsString('id="blog-widgets-container"', $content);
    }
}
