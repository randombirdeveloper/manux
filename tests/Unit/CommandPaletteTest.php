<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Navigation\CommandPaletteRegistry;
use PHPUnit\Framework\TestCase;

class CommandPaletteTest extends TestCase
{
    private CommandPaletteRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = new CommandPaletteRegistry();
    }

    public function testRegisterAndGetCommands(): void
    {
        $this->registry->registerCommand('nav.dashboard', 'Dashboard', route_path('admin.dashboard'), 'Ctrl+D', 'fa-home');
        $commands = $this->registry->getCommands();

        $this->assertCount(1, $commands);
        $this->assertEquals('Dashboard', $commands[0]['title']);
        $this->assertEquals('Ctrl+D', $commands[0]['shortcut']);
    }

    public function testSearchCommands(): void
    {
        $this->registry->registerCommand('nav.users', 'User Management', '/admin/users');
        $this->registry->registerCommand('nav.settings', 'System Settings', route_path('admin.settings.store'));

        $results = $this->registry->searchCommands('settings');
        $this->assertCount(1, $results);
        $this->assertEquals('System Settings', $results[0]['title']);
    }
}
