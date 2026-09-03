<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Plugins\ThreadSeoPlugin\Services\CategorySeoService;
use PHPUnit\Framework\TestCase;

final class CategorySeoFormRenderingTest extends TestCase
{
    public function testFormRenderingUsesExternalBehaviorAndLocalizedContent(): void
    {
        $html = (new CategorySeoService())->renderFormFields();

        self::assertStringContainsString('data-category-seo-preview', $html);
        self::assertStringContainsString('name="seo_meta_title"', $html);
        self::assertStringContainsString('name="seo_robots_control"', $html);
        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('<!--', $html);
        self::assertStringNotContainsString('style=', $html);
    }
}
