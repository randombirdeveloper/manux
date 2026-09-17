<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Plugins\BlogPlugin\Domain\Enums\BlogViewMode;
use PHPUnit\Framework\TestCase;

class BlogViewModeTest extends TestCase
{
    private array $originalCookie;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalCookie = $_COOKIE;
    }

    protected function tearDown(): void
    {
        $_COOKIE = $this->originalCookie;
        parent::tearDown();
    }

    public function testDefaultLayoutModeIsTopWhenCookieNotSet(): void
    {
        unset($_COOKIE['blog_layout_mode']);

        $mode = BlogViewMode::fromOrDefault($_COOKIE['blog_layout_mode'] ?? null);

        $this->assertSame(BlogViewMode::TOP, $mode);
        $this->assertSame('top', $mode->value);
        $this->assertTrue($mode->isTop());
        $this->assertFalse($mode->isSidebar());
    }

    public function testLayoutModeIsSidebarWhenCookieIsSidebar(): void
    {
        $_COOKIE['blog_layout_mode'] = 'sidebar';

        $mode = BlogViewMode::fromOrDefault($_COOKIE['blog_layout_mode'] ?? null);

        $this->assertSame(BlogViewMode::SIDEBAR, $mode);
        $this->assertSame('sidebar', $mode->value);
        $this->assertTrue($mode->isSidebar());
        $this->assertFalse($mode->isTop());
    }

    public function testLayoutModeFallsBackToTopOnInvalidCookie(): void
    {
        $invalidValues = ['grid', 'table', 'columns', 'unknown', '', '123'];

        foreach ($invalidValues as $invalidValue) {
            $_COOKIE['blog_layout_mode'] = $invalidValue;

            $mode = BlogViewMode::fromOrDefault($_COOKIE['blog_layout_mode'] ?? null);

            $this->assertSame(BlogViewMode::TOP, $mode);
            $this->assertSame('top', $mode->value);
        }
    }

    public function testEnumValuesAndOptions(): void
    {
        $this->assertSame(['top', 'sidebar'], BlogViewMode::values());
        $options = BlogViewMode::options();
        $this->assertCount(2, $options);
        $this->assertSame('top', $options[0]['value']);
        $this->assertSame('sidebar', $options[1]['value']);
    }
}
