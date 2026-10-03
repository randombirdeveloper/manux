<?php

declare(strict_types=1);

namespace Tests\Unit\Markdown;

use App\Infrastructure\Services\Markdown\HtmlToMarkdownConverter;
use PHPUnit\Framework\TestCase;

final class HtmlToMarkdownConverterTest extends TestCase
{
    public function testReturnsPlainTextAsIs(): void
    {
        $input = 'Hello world, this is regular markdown **text**.';
        $this->assertSame($input, HtmlToMarkdownConverter::convert($input));
    }

    public function testConvertsInlineFormatting(): void
    {
        $html = '<p><strong>Bold</strong> and <em>Italic</em> and <u>Underline</u> and <del>Strike</del></p>';
        $expected = '**Bold** and *Italic* and [u]Underline[/u] and ~~Strike~~';
        $this->assertSame($expected, HtmlToMarkdownConverter::convert($html));
    }

    public function testConvertsHeadings(): void
    {
        $html = '<h1>Title 1</h1><h2>Title 2</h2><h3>Title 3</h3>';
        $converted = HtmlToMarkdownConverter::convert($html);
        $this->assertStringContainsString('# Title 1', $converted);
        $this->assertStringContainsString('## Title 2', $converted);
        $this->assertStringContainsString('### Title 3', $converted);
    }

    public function testConvertsCodeAndPreBlocks(): void
    {
        $html = '<p>Check this <code>const x = 1;</code> inline code.</p><pre><code class="language-php">&lt;?php echo "hello"; ?&gt;</code></pre>';
        $converted = HtmlToMarkdownConverter::convert($html);
        $this->assertStringContainsString('`const x = 1;`', $converted);
        $this->assertStringContainsString('```php', $converted);
        $this->assertStringContainsString('<?php echo "hello"; ?>', $converted);
    }

    public function testConvertsBlockquotesAndLists(): void
    {
        $html = '<blockquote>Quoted text line 1<br>Quoted text line 2</blockquote><ul><li>Item 1</li><li>Item 2</li></ul><ol><li>Step 1</li><li>Step 2</li></ol>';
        $converted = HtmlToMarkdownConverter::convert($html);
        $this->assertStringContainsString('> Quoted text line 1', $converted);
        $this->assertStringContainsString('- Item 1', $converted);
        $this->assertStringContainsString('- Item 2', $converted);
        $this->assertStringContainsString('1. Step 1', $converted);
        $this->assertStringContainsString('2. Step 2', $converted);
    }

    public function testConvertsLinksAndImages(): void
    {
        $html = '<p><a href="https://example.com">Visit Example</a> and <img src="https://example.com/pic.png" alt="My Pic"></p>';
        $converted = HtmlToMarkdownConverter::convert($html);
        $this->assertStringContainsString('[Visit Example](https://example.com)', $converted);
        $this->assertStringContainsString('![My Pic](https://example.com/pic.png)', $converted);
    }

    public function testConvertsTables(): void
    {
        $html = '<table><tr><th>Col 1</th><th>Col 2</th></tr><tr><td>Val 1</td><td>Val 2</td></tr></table>';
        $converted = HtmlToMarkdownConverter::convert($html);
        $this->assertStringContainsString('| Col 1 | Col 2 |', $converted);
        $this->assertStringContainsString('| --- | --- |', $converted);
        $this->assertStringContainsString('| Val 1 | Val 2 |', $converted);
    }

    public function testConvertsSpoilers(): void
    {
        $html = '<details><summary>Warning</summary>Secret content</details>';
        $converted = HtmlToMarkdownConverter::convert($html);
        $this->assertStringContainsString('[spoiler title="Warning"]', $converted);
        $this->assertStringContainsString('Secret content', $converted);
        $this->assertStringContainsString('[/spoiler]', $converted);
    }
}
