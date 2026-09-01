<?php

declare(strict_types=1);

namespace Tests\Unit\Components;

use PHPUnit\Framework\TestCase;
use App\Http\Components\CommandPaletteComponent;
use App\I18n\Translator;

class CommandPaletteComponentTest extends TestCase
{
    public function testCommandListGenerationForMember(): void
    {
        $translator = $this->createMock(Translator::class);
        $translator->method('trans')->willReturn('Translated Text');

        $component = new CommandPaletteComponent($translator);
        $commands = $component->getCommands(2);

        $this->assertCount(3, $commands);
    }

    public function testCommandListGenerationForAdmin(): void
    {
        $translator = $this->createMock(Translator::class);
        $translator->method('trans')->willReturn('Translated Text');

        $component = new CommandPaletteComponent($translator);
        $commands = $component->getCommands(1);

        $this->assertCount(6, $commands);
        $html = $component->renderHtml($commands);

        $this->assertStringContainsString('data-command-palette', $html);
        $this->assertStringContainsString('data-palette-search', $html);
        $this->assertStringContainsString('data-palette-item', $html);
    }
}
