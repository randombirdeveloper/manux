<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ViewHelpersTest extends TestCase
{
    public function testNormalizeFaIcon(): void
    {
        self::assertSame('fa-solid fa-user', normalize_fa_icon('user'));
        self::assertSame('fa-solid fa-star', normalize_fa_icon('fa-star'));
        self::assertSame('fa-regular fa-bell', normalize_fa_icon('fa-regular fa-bell'));
        self::assertSame('fa-solid fa-folder', normalize_fa_icon(''));
        self::assertSame('fa-solid fa-heart', normalize_fa_icon('fa-fa-heart'));
    }

    public function testIsFaIcon(): void
    {
        self::assertTrue(is_fa_icon(''));
        self::assertTrue(is_fa_icon('fa-star'));
        self::assertTrue(is_fa_icon('star'));
        self::assertFalse(is_fa_icon('invalid/path.png'));
    }

    public function testRenderStatCard(): void
    {
        $html = render_stat_card('Active Users', 120, 'fa-solid fa-users', '+12%', 'up');
        self::assertStringContainsString('Active Users', $html);
        self::assertStringContainsString('120', $html);
        self::assertStringContainsString('+12%', $html);
        self::assertStringContainsString('stat-card', $html);

        $htmlAlias = renderStatCard('Sales', 50, 'fa-solid fa-cart', '-5%', 'down');
        self::assertStringContainsString('Sales', $htmlAlias);
        self::assertStringContainsString('50', $htmlAlias);
        self::assertStringContainsString('-5%', $htmlAlias);
    }

    public function testRenderStatusCardAndEmptyState(): void
    {
        $statusHtml = render_status_card(['message' => 'Status alert', 'type' => 'info']);
        self::assertNotEmpty($statusHtml);

        $emptyHtml = render_empty_state(['message' => 'No items found']);
        self::assertNotEmpty($emptyHtml);
    }
}
