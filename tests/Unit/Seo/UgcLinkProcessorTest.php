<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\UgcLinkProcessor;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class UgcLinkProcessorTest extends TestCase
{
    private UgcLinkProcessor $processor;

    protected function setUp(): void
    {
        $this->processor = new UgcLinkProcessor('https://forum.test');
    }

    public function testExternalLinkGetsUgcAndNofollow(): void
    {
        $html = '<p>Check out <a href="https://example.com/page">this site</a> for info.</p>';
        $result = $this->processor->process($html);

        $this->assertStringContainsString('rel="nofollow ugc noopener"', $result);
        $this->assertStringContainsString('href="https://example.com/page"', $result);
    }

    public function testInternalLinkRemainsUntouched(): void
    {
        $html = '<p>Go to <a href="https://forum.test/threads/123">internal thread</a> or <a href="/categories/2">category</a>.</p>';
        $result = $this->processor->process($html);

        $this->assertStringNotContainsString('ugc', $result);
        $this->assertStringNotContainsString('nofollow', $result);
        $this->assertSame($html, $result);
    }

    public function testExistingRelIsAugmented(): void
    {
        $html = '<p><a href="https://external.com" rel="author">Author</a></p>';
        $result = $this->processor->process($html);

        $this->assertStringContainsString('author', $result);
        $this->assertStringContainsString('ugc', $result);
        $this->assertStringContainsString('nofollow', $result);
        $this->assertStringContainsString('noopener', $result);
    }
}
