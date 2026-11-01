<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\View\LayoutContext;
use App\View\ViewRenderer;
use PHPUnit\Framework\TestCase;

final class LayoutContextIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        LayoutContext::clear();
    }

    protected function tearDown(): void
    {
        LayoutContext::clear();
        parent::tearDown();
    }

    public function testViewRendererAutoPushesAndPopsContent(): void
    {
        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'layout_test_' . bin2hex(random_bytes(4)) . '.twig';
        file_put_contents($tmpFile, '{{ render_content() }}');

        try {
            $output = ViewRenderer::capture($tmpFile, ['content' => '<strong>Rendered via ViewRenderer</strong>']);
            $this->assertSame('<strong>Rendered via ViewRenderer</strong>', $output);

            $this->assertFalse(LayoutContext::has());
        } finally {
            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }
        }
    }
}
