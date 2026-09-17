<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Plugins\BlogPlugin\Domain\Enums\BlogSearchScope;
use PHPUnit\Framework\TestCase;

final class BlogSearchScopeTest extends TestCase
{
    public function testEnumValues(): void
    {
        $this->assertSame('general', BlogSearchScope::GENERAL->value);
        $this->assertSame('title', BlogSearchScope::TITLE->value);
        $this->assertSame('content', BlogSearchScope::CONTENT->value);
        $this->assertSame('author', BlogSearchScope::AUTHOR->value);
        $this->assertSame('tag', BlogSearchScope::TAG->value);
    }

    public function testFromOrDefault(): void
    {
        $this->assertSame(BlogSearchScope::GENERAL, BlogSearchScope::fromOrDefault(null));
        $this->assertSame(BlogSearchScope::GENERAL, BlogSearchScope::fromOrDefault(''));
        $this->assertSame(BlogSearchScope::GENERAL, BlogSearchScope::fromOrDefault('invalid_scope'));
        $this->assertSame(BlogSearchScope::TITLE, BlogSearchScope::fromOrDefault('title'));
        $this->assertSame(BlogSearchScope::CONTENT, BlogSearchScope::fromOrDefault('content'));
        $this->assertSame(BlogSearchScope::AUTHOR, BlogSearchScope::fromOrDefault('author'));
        $this->assertSame(BlogSearchScope::TAG, BlogSearchScope::fromOrDefault('tag'));
    }

    public function testOptionsStructure(): void
    {
        $options = BlogSearchScope::options();
        $this->assertCount(5, $options);
        foreach ($options as $option) {
            $this->assertArrayHasKey('value', $option);
            $this->assertArrayHasKey('label', $option);
            $this->assertNotEmpty($option['label']);
        }
    }
}
