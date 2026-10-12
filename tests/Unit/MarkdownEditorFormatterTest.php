<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Editor\MarkdownEditorFormatter;
use PHPUnit\Framework\TestCase;

final class MarkdownEditorFormatterTest extends TestCase
{
    private MarkdownEditorFormatter $formatter;

    protected function setUp(): void
    {
        $this->formatter = new MarkdownEditorFormatter();
    }

    public function testEmptyContentReturnsEmptyString(): void
    {
        self::assertSame('', $this->formatter->render(''));
        self::assertSame('', $this->formatter->render('   '));
    }

    public function testPlainTextPreservesAmpersandAndSqlTokensSafely(): void
    {
        $result = $this->formatter->render('A & B and table--comment with DROP TABLE');
        self::assertStringContainsString('A &amp; B', $result);
        self::assertStringContainsString('table--comment', $result);
        self::assertStringContainsString('DROP TABLE', $result);
    }

    public function testHtmlTagsInPlainTextAreEscaped(): void
    {
        $result = $this->formatter->render('Here is a <div>test</div> snippet');
        self::assertStringContainsString('&lt;div&gt;test&lt;/div&gt;', $result);
        self::assertStringNotContainsString('<div>test</div>', $result);
    }

    public function testBoldAndItalicFormatting(): void
    {
        $result = $this->formatter->render('This is **bold** and *italic* text');
        self::assertStringContainsString('<strong>bold</strong>', $result);
        self::assertStringContainsString('<em>italic</em>', $result);
    }

    public function testSafeMarkdownLinksAreRendered(): void
    {
        $result = $this->formatter->render('Check [Forum Docs](https://example.com/docs)');
        self::assertStringContainsString('<a href="https://example.com/docs"', $result);
        self::assertStringContainsString('Forum Docs</a>', $result);
    }

    public function testUnsafeLinkSchemesAreNotRenderedAsAnchor(): void
    {
        $result = $this->formatter->render('Attack [Click](javascript:alert(1))');
        self::assertStringNotContainsString('href="javascript:', $result);
    }

    public function testCodeBlocksPreserveContentWithoutExecution(): void
    {
        $code = "```php\necho 'Hello World';\n```";
        $result = $this->formatter->render($code);
        self::assertStringContainsString('<pre', $result);
        self::assertStringContainsString('<code', $result);
        self::assertStringContainsString('Hello World', $result);
    }

    public function testInlineCodeFormatting(): void
    {
        $result = $this->formatter->render('Run `composer test` to verify');
        self::assertStringContainsString('<code>composer test</code>', $result);
    }

    public function testQuoteWithAuthorIsRendered(): void
    {
        $input = "[quote=\"admin\"]\nThis is an important announcement.\n[/quote]";
        $result = $this->formatter->render($input);
        self::assertStringContainsString('<blockquote class="post-quote', $result);
        self::assertStringContainsString('admin:', $result);
        self::assertStringContainsString('This is an important announcement.', $result);
    }

    public function testQuoteWithoutAuthorIsRendered(): void
    {
        $input = "[quote]\nAnonymous quote content.\n[/quote]";
        $result = $this->formatter->render($input);
        self::assertStringContainsString('<blockquote class="post-quote', $result);
        self::assertStringContainsString('Anonymous quote content.', $result);
    }

    public function testXssPayloadsAreSanitized(): void
    {
        $input = '<script>alert(1)</script><img src="x" onerror="alert(2)">';
        $result = $this->formatter->render($input);
        self::assertStringNotContainsString('<script>', $result);
        self::assertStringNotContainsString('onerror', $result);
    }

    public function testRenderBlogPreservesHtmlParagraphs(): void
    {
        $input = '<p>Tarihî romantizm mangalarında mekân yalnızca dekor değildir.</p>';
        $result = $this->formatter->renderBlog($input);
        self::assertStringContainsString('<p>Tarihî romantizm mangalarında mekân yalnızca dekor değildir.</p>', $result);
        self::assertStringNotContainsString('&lt;p&gt;', $result);
    }
}
