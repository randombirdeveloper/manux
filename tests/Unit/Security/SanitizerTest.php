<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Security\Sanitizer;
use PHPUnit\Framework\TestCase;

final class SanitizerTest extends TestCase
{
    private Sanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sanitizer = Sanitizer::getInstance();
    }

    public function testSanitizeTextEscapesHtmlCharacters(): void
    {
        $input = '<script>alert("XSS")</script> & "quotes" \'single\'';
        $result = $this->sanitizer->sanitize($input, 'text');

        self::assertStringNotContainsString('<script>', $result);
        self::assertStringContainsString('&lt;script&gt;', $result);
        self::assertStringContainsString('&quot;quotes&quot;', $result);
        self::assertTrue(str_contains($result, '&apos;single&apos;') || str_contains($result, '&#039;single&#039;'));
    }

    public function testSanitizeTextDoesNotDoubleEscape(): void
    {
        $input = '&quot;Already Escaped&quot; &amp; &lt;b&gt;bold&lt;/b&gt;';
        $result = $this->sanitizer->sanitize($input, 'text');

        self::assertSame($input, $result);
    }

    public function testSanitizeAttributeEscapesProperly(): void
    {
        $input = 'value" onclick="alert(1)" data-val=\'test\'';
        $result = $this->sanitizer->sanitize($input, 'attr');

        self::assertStringNotContainsString('"', $result);
        self::assertStringContainsString('&quot;', $result);
        self::assertTrue(str_contains($result, '&apos;') || str_contains($result, '&#039;'));
    }

    public function testSanitizeUrlAllowsSafeSchemes(): void
    {
        self::assertSame('https://example.com/path?foo=bar', $this->sanitizer->sanitize('https://example.com/path?foo=bar', 'url'));
        self::assertSame('http://example.com', $this->sanitizer->sanitize('http://example.com', 'url'));
        self::assertSame('mailto:user@example.com', $this->sanitizer->sanitize('mailto:user@example.com', 'url'));
        self::assertSame('/relative/path?id=1', $this->sanitizer->sanitize('/relative/path?id=1', 'url'));
        self::assertSame('#anchor', $this->sanitizer->sanitize('#anchor', 'url'));
    }

    public function testSanitizeUrlRejectsDangerousSchemes(): void
    {
        self::assertSame('', $this->sanitizer->sanitize('javascript:alert(1)', 'url'));
        self::assertSame('', $this->sanitizer->sanitize('data:text/html,<script>alert(1)</script>', 'url'));
        self::assertSame('', $this->sanitizer->sanitize('vbscript:msgbox(1)', 'url'));
        self::assertSame('', $this->sanitizer->sanitize('//evil.com', 'url'));
        self::assertSame('', $this->sanitizer->sanitize('/\\evil.com', 'url'));
    }

    public function testSanitizeRichHtmlAllowsPermittedTagsAndStripsScripts(): void
    {
        $html = '<p class="lead">Hello <b>World</b>! <script>alert(1)</script><a href="https://example.com">Visit</a></p>';
        $cleaned = $this->sanitizer->sanitize($html, 'rich_html');

        self::assertStringContainsString('<p>Hello <b>World</b>! <a href="https://example.com">Visit</a></p>', $cleaned);
        self::assertStringNotContainsString('<script>', $cleaned);
    }

    public function testGlobalSanitizeHelper(): void
    {
        self::assertSame('&lt;b&gt;test&lt;/b&gt;', sanitize('<b>test</b>'));
        self::assertSame('https://example.com', sanitize('https://example.com', 'url'));
    }
}
