<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Editor\MarkdownEditorFormatter;
use PHPUnit\Framework\TestCase;

class RichEditorTest extends TestCase
{
    private MarkdownEditorFormatter $formatter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->formatter = new MarkdownEditorFormatter();
    }

    public function testMarkdownFormatting(): void
    {
        $rendered = $this->formatter->render('Hello **world** and *php* with `code`');
        $this->assertStringContainsString('<strong>world</strong>', $rendered);
        $this->assertStringContainsString('<em>php</em>', $rendered);
        $this->assertStringContainsString('<code>code</code>', $rendered);
    }

    public function testSanitization(): void
    {
        $rendered = $this->formatter->render('<script>alert("xss")</script>');
        $this->assertStringNotContainsString('<script>', $rendered);
    }
}
