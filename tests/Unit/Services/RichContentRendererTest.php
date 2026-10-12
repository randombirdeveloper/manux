<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Application\DTOs\RichContentContext;
use App\Infrastructure\Services\Markdown\RichContentRenderer;
use PHPUnit\Framework\TestCase;

final class RichContentRendererTest extends TestCase
{
    private RichContentRenderer $renderer;

    protected function setUp(): void
    {
        $this->renderer = new RichContentRenderer();
    }

    public function testEmptyContentReturnsEmpty(): void
    {
        self::assertSame('', $this->renderer->render(''));
        self::assertSame('', $this->renderer->render('   '));
    }

    public function testHeadersAndListsFormatting(): void
    {
        $markdown = "## Heading 2\n### Heading 3\n\n- Item 1\n- Item 2\n\n1. Numbered 1\n2. Numbered 2";
        $result = $this->renderer->render($markdown, new RichContentContext(contentFormat: 'markdown_v1'));

        self::assertStringContainsString('<h2>Heading 2</h2>', $result);
        self::assertStringContainsString('<h3>Heading 3</h3>', $result);
        self::assertStringContainsString('<ul>', $result);
        self::assertStringContainsString('<li>Item 1</li>', $result);
        self::assertStringContainsString('<ol>', $result);
        self::assertStringContainsString('<li>Numbered 1</li>', $result);
    }

    public function testGfmTableRendering(): void
    {
        $markdown = "| Column A | Column B |\n| --- | --- |\n| Val 1 | Val 2 |";
        $result = $this->renderer->render($markdown, new RichContentContext(contentFormat: 'markdown_v1'));

        self::assertStringContainsString('table', $result);
        self::assertStringContainsString('<thead', $result);
        self::assertStringContainsString('Column A', $result);
        self::assertStringContainsString('Val 1', $result);
    }

    public function testTaskListRendering(): void
    {
        $markdown = "- [x] Done task\n- [ ] Pending task";
        $result = $this->renderer->render($markdown, new RichContentContext(contentFormat: 'markdown_v1'));

        self::assertStringContainsString('type="checkbox"', $result);
        self::assertStringContainsString('checked', $result);
        self::assertStringContainsString('Done task', $result);
        self::assertStringContainsString('Pending task', $result);
    }

    public function testStrikethroughAndUnderline(): void
    {
        $markdown = "~~striked~~ and [u]underlined[/u]";
        $result = $this->renderer->render($markdown, new RichContentContext(contentFormat: 'markdown_v1'));

        self::assertStringContainsString('<del>striked</del>', $result);
        self::assertStringContainsString('<u class="underline', $result);
        self::assertStringContainsString('underlined</u>', $result);
    }

    public function testSpoilerCollapseAndBlur(): void
    {
        $collapse = '[spoiler title="Secret Plot"]The protagonist wins.[/spoiler]';
        $resultCollapse = $this->renderer->render($collapse, new RichContentContext(contentFormat: 'markdown_v1'));
        self::assertStringContainsString('spoiler-widget', $resultCollapse);
        self::assertStringContainsString('Secret Plot', $resultCollapse);

        $blur = '[spoiler type="blur"]Hidden text[/spoiler]';
        $resultBlur = $this->renderer->render($blur, new RichContentContext(contentFormat: 'markdown_v1'));
        self::assertStringContainsString('spoiler-widget--blur', $resultBlur);
        self::assertStringContainsString('Hidden text', $resultBlur);
    }

    public function testUserMention(): void
    {
        $markdown = "Hello @syrox and @alice!";
        $result = $this->renderer->render($markdown, new RichContentContext(contentFormat: 'markdown_v1'));

        self::assertStringContainsString('mention-tag', $result);
        self::assertStringContainsString('data-mention="syrox"', $result);
        self::assertStringContainsString('data-mention="alice"', $result);
    }

    public function testVideoEmbed(): void
    {
        $markdown = '[[embed provider="youtube" id="dQw4w9WgXcQ" kind="video" title="Rick Astley"]]';
        $result = $this->renderer->render($markdown, new RichContentContext(contentFormat: 'markdown_v1'));

        self::assertStringContainsString('rich-embed--youtube', $result);
        self::assertStringContainsString('data-embed-id="dQw4w9WgXcQ"', $result);
        self::assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $result);
    }

    public function testXssPayloadsAreSanitized(): void
    {
        $attack = '<script>alert(1)</script><iframe src="evil.com"></iframe>';
        $result = $this->renderer->render($attack, new RichContentContext(contentFormat: 'markdown_v1'));

        self::assertStringNotContainsString('<script>', $result);
        self::assertStringNotContainsString('<iframe', $result);
    }

    public function testStripFormatting(): void
    {
        $markdown = "# Header\n**Bold** and [link](https://example.com) with [u]underline[/u] and [spoiler]secret[/spoiler]";
        $stripped = $this->renderer->stripFormatting($markdown);

        self::assertSame('Header Bold and link with underline and secret', $stripped);
    }

    public function testBlogContentPreservesHtmlParagraphsAndFormatting(): void
    {
        $html = '<p>Tarihî romantizm mangalarında mekân yalnızca dekor değildir.</p><p>İkinci paragraf <strong>kalın</strong> ve <em>italik</em>.</p>';
        $result = $this->renderer->render($html, new RichContentContext(contentFormat: 'blog'));

        self::assertStringContainsString('<p>Tarihî romantizm mangalarında mekân yalnızca dekor değildir.</p>', $result);
        self::assertStringContainsString('<p>İkinci paragraf <strong>kalın</strong> ve <em>italik</em>.</p>', $result);
        self::assertStringNotContainsString('&lt;p&gt;', $result);
        self::assertStringNotContainsString('&lt;/p&gt;', $result);
    }

    public function testBlogContentRendersMarkdownAndHtmlMixed(): void
    {
        $mixed = "### Tarihî Romantizm\n\n<p>Özel HTML paragrafı.</p>\n\n**Markdown kalın** metin.";
        $result = $this->renderer->render($mixed, new RichContentContext(contentFormat: 'blog'));

        self::assertStringContainsString('<h3>Tarihî Romantizm</h3>', $result);
        self::assertStringContainsString('<p>Özel HTML paragrafı.</p>', $result);
        self::assertStringContainsString('<strong>Markdown kalın</strong>', $result);
        self::assertStringNotContainsString('&lt;p&gt;', $result);
    }

    public function testBlogContentSanitizesMaliciousPayloads(): void
    {
        $payload = '<p>Güvenli paragraf.</p><script>alert("xss")</script><img src="x" onerror="alert(1)"><a href="javascript:alert(2)">tıkla</a>';
        $result = $this->renderer->render($payload, new RichContentContext(contentFormat: 'blog'));

        self::assertStringContainsString('<p>Güvenli paragraf.</p>', $result);
        self::assertStringNotContainsString('<script>', $result);
        self::assertStringNotContainsString('onerror', $result);
        self::assertStringNotContainsString('javascript:', $result);
    }
}
