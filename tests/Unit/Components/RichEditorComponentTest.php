<?php

declare(strict_types=1);

namespace Tests\Unit\Components;

use App\View\Components\Forum\RichEditorComponent;
use PHPUnit\Framework\TestCase;

final class RichEditorComponentTest extends TestCase
{
    public function testComponentMetadata(): void
    {
        $component = new RichEditorComponent();
        $this->assertSame('rich-editor', $component->getName());
        $this->assertSame('forum', $component->getCategory());
        $this->assertSame('pen-to-square', $component->getIcon());
        $this->assertIsArray($component->getDefaultProps());
        $this->assertIsArray($component->getEditableProps());
    }

    public function testRenderOutputsRequiredDataAttributes(): void
    {
        $component = new RichEditorComponent();
        $html = $component->render([
            'name' => 'content',
            'id' => 'custom-editor-id',
            'value' => 'Hello **World**',
            'placeholder' => 'Write something...',
            'min_height' => '250px',
        ]);

        $this->assertStringContainsString("id='custom-editor-id'", $html);
        $this->assertStringContainsString("data-rich-editor='true'", $html);
        $this->assertStringContainsString("data-preview-url=", $html);
        $this->assertStringContainsString("data-upload-url=", $html);
        $this->assertStringContainsString("data-import-url=", $html);
        $this->assertStringContainsString("data-mention-url=", $html);
        $this->assertStringContainsString("data-emoji-url=", $html);
        $this->assertStringContainsString("data-rich-editor-surface='true'", $html);
        $this->assertStringContainsString("data-rich-editor-source='true'", $html);
        $this->assertStringContainsString("data-rich-editor-preview='true'", $html);
        $this->assertStringContainsString("data-count-words", $html);
        $this->assertStringContainsString("data-count-chars", $html);
        $this->assertStringContainsString('Hello **World**', $html);
    }

    public function testToolbarButtonsToggleAccordingToProps(): void
    {
        $component = new RichEditorComponent();
        $htmlWithoutMedia = $component->render([
            'allow_media' => false,
            'allow_embeds' => false,
            'allow_spoilers' => false,
            'allow_tables' => false,
            'allow_source_mode' => false,
            'show_preview' => false,
        ]);

        $this->assertStringNotContainsString("data-action='upload-image'", $htmlWithoutMedia);
        $this->assertStringNotContainsString("data-action='insert-video'", $htmlWithoutMedia);
        $this->assertStringNotContainsString("data-action='insert-spoiler'", $htmlWithoutMedia);
        $this->assertStringNotContainsString("data-action='insert-table'", $htmlWithoutMedia);
        $this->assertStringNotContainsString("data-action='toggle-source'", $htmlWithoutMedia);
        $this->assertStringNotContainsString("data-action='toggle-preview'", $htmlWithoutMedia);
    }

    public function testSemanticClassesAndZeroTailwindDependencies(): void
    {
        $component = new RichEditorComponent();
        $html = $component->render([
            'name' => 'content',
            'id' => 'theme-editor',
            'value' => 'Sample content',
        ]);

        $this->assertStringContainsString("class='rich-editor-container'", $html);
        $this->assertStringContainsString("class='rich-editor-toolbar'", $html);
        $this->assertStringContainsString("class='rich-editor-tool-btn'", $html);
        $this->assertStringContainsString("class='rich-editor-divider'", $html);
        $this->assertStringContainsString("class='rich-editor-tabs'", $html);
        $this->assertStringContainsString("class='rich-editor-tab-btn is-active'", $html);
        $this->assertStringContainsString("class='rich-editor-split-grid'", $html);
        $this->assertStringContainsString("class='rich-editor-pane rich-editor-pane--visual is-active'", $html);
        $this->assertStringContainsString("class='rich-editor-pane rich-editor-pane--markdown'", $html);
        $this->assertStringContainsString("class='rich-editor-pane rich-editor-pane--preview'", $html);
        $this->assertStringContainsString("class='rich-editor-footer'", $html);
        $this->assertStringContainsString("class='rich-editor-chip rich-editor-chip--format'", $html);
        $this->assertStringContainsString("class='rich-editor-chip rich-editor-chip--status'", $html);
        $this->assertStringContainsString("class='rich-editor-chip rich-editor-chip--counter'", $html);

        $this->assertStringNotContainsString('btn--xs', $html);
        $this->assertStringNotContainsString('btn--ghost', $html);
        $this->assertStringNotContainsString('badge--neutral', $html);
        $this->assertStringNotContainsString('badge--surface', $html);
        $this->assertStringNotContainsString('bg-black/20', $html);
        $this->assertStringNotContainsString('bg-white/10', $html);
        $this->assertStringNotContainsString('border-white/10', $html);
        $this->assertStringNotContainsString('divide-white/10', $html);
        $this->assertStringNotContainsString('bg-surface/30', $html);
        $this->assertStringNotContainsString('bg-surface/50', $html);
        $this->assertStringNotContainsString('bg-surface/60', $html);
        $this->assertStringNotContainsString('bg-emerald-400', $html);
    }
}
