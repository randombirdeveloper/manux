<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components\Custom;

use App\View\Components\Custom\CustomCardComponent;
use PHPUnit\Framework\TestCase;

class CustomCardComponentTest extends TestCase
{
    public function testMetadataAndDefaultProps(): void
    {
        $comp = new CustomCardComponent();
        self::assertSame('custom-card', $comp->getName());
        self::assertSame('content', $comp->getCategory());
        self::assertSame('fa-id-card', $comp->getIcon());

        $props = $comp->getDefaultProps();
        self::assertArrayHasKey('title', $props);
        self::assertArrayHasKey('content', $props);
        self::assertArrayHasKey('image_url', $props);
        self::assertArrayHasKey('badge', $props);
        self::assertArrayHasKey('variant', $props);
        self::assertArrayHasKey('link_url', $props);
    }

    public function testEditablePropsList(): void
    {
        $comp = new CustomCardComponent();
        $editable = $comp->getEditableProps();

        self::assertSame('text', $editable['title']);
        self::assertSame('textarea', $editable['content']);
        self::assertSame('text', $editable['image_url']);
        self::assertSame('text', $editable['badge']);
        self::assertStringStartsWith('select:', $editable['variant']);
        self::assertSame('text', $editable['link_url']);
    }

    public function testRenderBasicCard(): void
    {
        $comp = new CustomCardComponent();
        $html = $comp->render([
            'title' => 'Test Card Title',
            'content' => 'Test Card Content',
            'badge' => 'Featured',
            'variant' => 'glass',
        ]);

        self::assertStringContainsString('Test Card Title', $html);
        self::assertStringContainsString('Test Card Content', $html);
        self::assertStringContainsString('Featured', $html);
        self::assertStringContainsString('backdrop-blur-md', $html);
    }

    public function testRenderCardWithImageAndLink(): void
    {
        $comp = new CustomCardComponent();
        $html = $comp->render([
            'title' => 'Linked Card',
            'content' => 'Linked content',
            'image_url' => 'https://example.com/sample.jpg',
            'link_url' => 'https://example.com/target',
        ]);

        self::assertStringContainsString('https://example.com/sample.jpg', $html);
        self::assertStringContainsString('https://example.com/target', $html);
        self::assertStringContainsString('<a href=', $html);
    }

    public function testSanitizesXssInput(): void
    {
        $comp = new CustomCardComponent();
        $html = $comp->render([
            'title' => '<script>alert("xss")</script>Clean Title',
            'badge' => '<b>Bold</b>',
        ]);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('Clean Title', $html);
    }
}
