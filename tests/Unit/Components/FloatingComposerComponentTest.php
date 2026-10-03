<?php

declare(strict_types=1);

namespace Tests\Unit\Components;

use App\View\Components\Forum\FloatingComposerComponent;
use PHPUnit\Framework\TestCase;

final class FloatingComposerComponentTest extends TestCase
{
    public function testMetadataAndDefaults(): void
    {
        $comp = new FloatingComposerComponent();
        $this->assertSame('floating-composer', $comp->getName());
        $this->assertSame('forum', $comp->getCategory());
        $this->assertSame('message-pen', $comp->getIcon());
        $this->assertIsArray($comp->getDefaultProps());
        $this->assertIsArray($comp->getEditableProps());
    }

    public function testRenderOutputsDockAndAttributes(): void
    {
        $comp = new FloatingComposerComponent();
        $html = $comp->render([
            'thread_id' => 42,
            'is_locked' => false,
            'can_reply' => true,
        ]);

        $this->assertStringContainsString('data-floating-composer', $html);
        $this->assertStringContainsString('data-thread-id="42"', $html);
        $this->assertStringContainsString('data-composer-trigger', $html);
        $this->assertStringContainsString('data-composer-card', $html);
        $this->assertStringContainsString('data-composer-form', $html);
    }

    public function testRenderReturnsEmptyWhenLockedOrCannotReply(): void
    {
        $comp = new FloatingComposerComponent();
        $this->assertSame('', $comp->render(['is_locked' => true]));
        $this->assertSame('', $comp->render(['can_reply' => false]));
    }
}
