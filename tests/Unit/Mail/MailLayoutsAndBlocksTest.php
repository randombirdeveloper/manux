<?php

declare(strict_types=1);

namespace Tests\Unit\Mail;

use App\Mail\Domain\Blocks\ButtonBlock;
use App\Mail\Domain\Blocks\ContentListBlock;
use App\Mail\Domain\Blocks\DividerBlock;
use App\Mail\Domain\Blocks\HeadingBlock;
use App\Mail\Domain\Blocks\ImageBlock;
use App\Mail\Domain\Blocks\RichTextBlock;
use App\Mail\Domain\Blocks\SpacerBlock;
use App\Mail\Domain\Layouts\AnnouncementLayout;
use App\Mail\Domain\Layouts\CardLayout;
use App\Mail\Domain\Layouts\CorporateLayout;
use App\Mail\Domain\Layouts\MinimalLayout;
use App\Mail\Domain\Layouts\NewsletterLayout;
use App\Mail\Domain\ValueObjects\MailBranding;
use App\Mail\Domain\ValueObjects\MailContext;
use PHPUnit\Framework\TestCase;

final class MailLayoutsAndBlocksTest extends TestCase
{
    private MailBranding $branding;
    private MailContext $context;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branding = new MailBranding(
            siteName: 'Test Forum',
            siteUrl: 'https://forum.test',
            logoUrl: 'https://forum.test/logo.png',
            primaryColor: '#3b82f6',
            surfaceColor: '#ffffff',
            backgroundColor: '#f8fafc',
            textColor: '#0f172a',
            textMutedColor: '#64748b',
            borderColor: '#e2e8f0',
            footerText: 'Test Forum Footer'
        );

        $this->context = new MailContext(
            tenantId: 'default',
            locale: 'tr',
            branding: $this->branding,
            purpose: 'password_reset',
            variables: ['username' => 'Tester', 'action_url' => 'https://forum.test/act']
        );
    }

    public function testMinimalLayoutRendersHtml(): void
    {
        $layout = new MinimalLayout();
        $html = $layout->render($this->context, '<p>Inner Content</p>');

        self::assertStringContainsString('<!DOCTYPE html>', $html);
        self::assertStringContainsString('Test Forum', $html);
        self::assertStringContainsString('Inner Content', $html);
    }

    public function testCorporateLayoutRendersBrandElements(): void
    {
        $layout = new CorporateLayout();
        $html = $layout->render($this->context, '<div>Corporate Body</div>');

        self::assertStringContainsString('#3b82f6', $html);
        self::assertStringContainsString('https://forum.test/logo.png', $html);
        self::assertStringContainsString('Corporate Body', $html);
    }

    public function testCardLayoutRendersContainerBox(): void
    {
        $layout = new CardLayout();
        $html = $layout->render($this->context, '<div>Card Body</div>');

        self::assertStringContainsString('Card Body', $html);
        self::assertStringContainsString('#ffffff', $html);
    }

    public function testAnnouncementLayoutRendersHeaderBanner(): void
    {
        $layout = new AnnouncementLayout();
        $html = $layout->render($this->context, '<div>Announcement Content</div>');

        self::assertStringContainsString('Announcement Content', $html);
        self::assertStringContainsString('Test Forum', $html);
    }

    public function testNewsletterLayoutRendersMultiSectionShell(): void
    {
        $layout = new NewsletterLayout();
        $html = $layout->render($this->context, '<div>Newsletter Section</div>');

        self::assertStringContainsString('Newsletter Section', $html);
    }

    public function testHeadingBlockHtmlAndPlainText(): void
    {
        $block = new HeadingBlock();
        $props = ['text' => 'Main Heading <script>alert(1)</script>', 'level' => 'h2', 'align' => 'center'];

        $html = $block->render($props, $this->context);
        $plain = $block->renderPlainText($props, $this->context);

        self::assertStringContainsString('Main Heading', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('Main Heading', $plain);
    }

    public function testRichTextBlockSanitizesDangerousTags(): void
    {
        $block = new RichTextBlock();
        $props = ['content' => '<p>Hello <b>World</b></p><script>alert("xss")</script><iframe src="evil.com"></iframe>'];

        $html = $block->render($props, $this->context);
        $plain = $block->renderPlainText($props, $this->context);

        self::assertStringContainsString('<p>Hello <b>World</b></p>', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<iframe>', $html);
        self::assertStringContainsString('Hello World', $plain);
    }

    public function testButtonBlockRendersCtaAndPlainText(): void
    {
        $block = new ButtonBlock();
        $props = ['text' => 'Click Here', 'url' => 'https://forum.test/verify', 'variant' => 'primary', 'align' => 'center'];

        $html = $block->render($props, $this->context);
        $plain = $block->renderPlainText($props, $this->context);

        self::assertStringContainsString('Click Here', $html);
        self::assertStringContainsString('https://forum.test/verify', $html);
        self::assertStringContainsString('=> Click Here: https://forum.test/verify', $plain);
    }

    public function testImageBlockRendersImageTagSafely(): void
    {
        $block = new ImageBlock();
        $props = ['url' => 'https://forum.test/img.png', 'alt' => 'Hero Banner', 'width' => '100%', 'link_url' => 'https://forum.test'];

        $html = $block->render($props, $this->context);
        $plain = $block->renderPlainText($props, $this->context);

        self::assertStringContainsString('<img', $html);
        self::assertStringContainsString('https://forum.test/img.png', $html);
        self::assertStringContainsString('Hero Banner', $html);
        self::assertStringContainsString('[Hero Banner: https://forum.test/img.png]', $plain);
    }

    public function testDividerBlockAndSpacerBlock(): void
    {
        $divider = new DividerBlock();
        $spacer = new SpacerBlock();

        $divHtml = $divider->render(['style' => 'solid', 'margin' => 'md'], $this->context);
        $divPlain = $divider->renderPlainText([], $this->context);

        $spcHtml = $spacer->render(['height' => 24], $this->context);
        $spcPlain = $spacer->renderPlainText([], $this->context);

        self::assertStringContainsString('border-top: 1px solid', $divHtml);
        self::assertStringContainsString('---', $divPlain);
        self::assertStringContainsString('height: 24px', $spcHtml);
        self::assertSame("\n", $spcPlain);
    }

    public function testContentListBlockRendersItems(): void
    {
        $block = new ContentListBlock();
        $props = [
            'items' => [
                ['title' => 'Article 1', 'description' => 'Desc 1', 'url' => 'https://forum.test/1', 'badge' => 'New'],
                ['title' => 'Article 2', 'description' => 'Desc 2', 'url' => 'https://forum.test/2'],
            ],
        ];

        $html = $block->render($props, $this->context);
        $plain = $block->renderPlainText($props, $this->context);

        self::assertStringContainsString('Article 1', $html);
        self::assertStringContainsString('Desc 1', $html);
        self::assertStringContainsString('New', $html);
        self::assertStringContainsString('Article 2', $html);
        self::assertStringContainsString('* Article 1', $plain);
        self::assertStringContainsString('https://forum.test/1', $plain);
    }
}
