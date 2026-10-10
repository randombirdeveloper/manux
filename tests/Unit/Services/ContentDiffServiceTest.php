<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ContentDiffService;
use PHPUnit\Framework\TestCase;

final class ContentDiffServiceTest extends TestCase
{
    public function testComputesDiffBetweenTwoTexts(): void
    {
        $service = new ContentDiffService();
        $old = "Line 1\nLine 2\nLine 3";
        $new = "Line 1\nLine 2 modified\nLine 3\nLine 4";

        $diff = $service->computeDiff($old, $new);

        $this->assertNotEmpty($diff);
        $types = array_column($diff, 'type');
        $this->assertContains('unchanged', $types);
        $this->assertContains('added', $types);
    }

    public function testRenderUnifiedDiffHtml(): void
    {
        $service = new ContentDiffService();
        $old = "Hello\nWorld";
        $new = "Hello\nUniverse";

        $html = $service->renderUnifiedDiffHtml($old, $new);

        $this->assertStringContainsString('diff-view', $html);
        $this->assertStringContainsString('diff-line--added', $html);
        $this->assertStringContainsString('diff-line--removed', $html);
        $this->assertStringContainsString('Universe', $html);
    }
}
