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
        $tmpFile = tempnam(sys_get_temp_dir(), 'layout_test_');
        file_put_contents($tmpFile, '<?php load_content(); ?>');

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
