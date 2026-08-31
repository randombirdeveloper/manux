<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\ThreadPrefixIcon;
use PHPUnit\Framework\TestCase;

final class ThreadPrefixIconEnumTest extends TestCase
{
    public function testEnumHasNoneAndIconCases(): void
    {
        $cases = ThreadPrefixIcon::cases();
        $this->assertGreaterThanOrEqual(31, count($cases));
        $this->assertSame('', ThreadPrefixIcon::NONE->value);
        $this->assertSame('fa-tag', ThreadPrefixIcon::TAG->value);
        $this->assertSame('fa-star', ThreadPrefixIcon::STAR->value);
    }

    public function testLabelReturnsTranslationKey(): void
    {
        $this->assertSame('admin.modules.prefixes.icons.none', ThreadPrefixIcon::NONE->label());
        $this->assertSame('admin.modules.prefixes.icons.tag', ThreadPrefixIcon::TAG->label());
    }

    public function testOptionsReturnsValidSelectMapping(): void
    {
        $options = ThreadPrefixIcon::options();
        $this->assertArrayHasKey('', $options);
        $this->assertArrayHasKey('fa-tag', $options);
        $this->assertArrayHasKey('fa-star', $options);
    }
}
