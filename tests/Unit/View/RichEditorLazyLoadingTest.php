<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\View\Components\Forum\ReplyEditorComponent;
use App\View\Components\Forum\RichEditorComponent;
use App\View\Theme\StyleLoader;
use PHPUnit\Framework\TestCase;

final class RichEditorLazyLoadingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        StyleLoader::getInstance()->clear();
    }

    public function testRichEditorComponentDefaultsToEager(): void
    {
        $component = new RichEditorComponent();
        $defaults = $component->getDefaultProps();
        $this->assertArrayHasKey('lazy', $defaults);
        $this->assertFalse($defaults['lazy']);
    }

    public function testRichEditorRendersLazyAttributesWhenLazyTrue(): void
    {
        $component = new RichEditorComponent();
        $html = $component->render(['lazy' => true, 'id' => 'test-lazy-editor']);

        $this->assertStringContainsString("data-rich-editor='false'", $html);
        $this->assertStringContainsString("data-rich-editor-lazy='true'", $html);
        $this->assertStringContainsString("data-rich-editor-trigger='true'", $html);
        $this->assertStringContainsString("data-rich-editor-status='true'", $html);
        $this->assertStringContainsString("data-script-url=", $html);
        $this->assertStringContainsString("data-script-type='module'", $html);
        $this->assertStringContainsString("data-style-url=", $html);
        $this->assertStringContainsString("data-loading-text=", $html);
        $this->assertStringContainsString("data-error-text=", $html);
        $this->assertStringContainsString("data-retry-text=", $html);
        $this->assertStringContainsString("data-plain-text=", $html);

        $styleLoader = StyleLoader::getInstance();
        $this->assertTrue($styleLoader->hasScript('rich_editor_lazy_js'));
        $this->assertFalse($styleLoader->hasScript('rich_editor_js'));
        $this->assertTrue($styleLoader->hasStyle('rich_editor_css'));
        $scripts = $styleLoader->renderScripts(true);
        $this->assertStringContainsString('rich-editor-lazy', $scripts);
    }

    public function testRichEditorRendersEagerWhenLazyFalse(): void
    {
        $component = new RichEditorComponent();
        $html = $component->render(['lazy' => false, 'id' => 'test-eager-editor']);

        $this->assertStringContainsString("data-rich-editor='true'", $html);
        $this->assertStringNotContainsString("data-rich-editor-lazy='true'", $html);
        $this->assertStringNotContainsString("data-rich-editor-status='true'", $html);

        $styleLoader = StyleLoader::getInstance();
        $this->assertTrue($styleLoader->hasScript('rich_editor_js'));
        $this->assertTrue($styleLoader->hasStyle('rich_editor_css'));
        $this->assertFalse($styleLoader->hasScript('rich_editor_lazy_js'));
        $scripts = $styleLoader->renderScripts(true);
        $this->assertStringContainsString('type="module"', $scripts);
        $this->assertStringContainsString('/build/assets/rich_editor-js-rich-editor-', $scripts);
    }

    public function testReplyEditorComponentEnablesLazyByDefault(): void
    {
        $component = new ReplyEditorComponent();
        $html = $component->render([], [
            'thread' => (object)['id' => 42, 'is_locked' => false],
            'replyAvailability' => ['status' => 'authorized'],
        ]);

        $this->assertStringContainsString("data-rich-editor-lazy='true'", $html);
        $this->assertStringContainsString("data-rich-editor='false'", $html);

        $styleLoader = StyleLoader::getInstance();
        $this->assertTrue($styleLoader->hasScript('rich_editor_lazy_js'));
        $this->assertFalse($styleLoader->hasScript('rich_editor_js'));
        $this->assertTrue($styleLoader->hasStyle('rich_editor_css'));
    }

    public function testGuestPostingNoticeUsesCompactStatusCard(): void
    {
        $component = new ReplyEditorComponent();
        $html = $component->render([], [
            'thread' => (object)['id' => 42, 'is_locked' => false],
            'replyAvailability' => ['status' => 'guest_allowed'],
        ]);

        $this->assertStringContainsString("id='guest_nickname'", $html);
        $this->assertStringContainsString('status-card--info', $html);
        $this->assertStringContainsString('status-card--compact', $html);
        $this->assertStringContainsString('status-card--minimal', $html);
        $this->assertStringContainsString((string)__('threads.guest_posting_notice'), $html);
    }
}
