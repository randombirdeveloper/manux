<?php

declare(strict_types=1);

namespace Tests\Unit\Events;

use PHPUnit\Framework\TestCase;
use App\Events\HookBus;
use App\Events\UiHookRenderer;

class HookBusAndUiRendererTest extends TestCase
{
    public function testActionAndFilterPriorityOrder(): void
    {
        $bus = new HookBus();
        $output = [];

        $bus->addAction('test_action', function () use (&$output) {
            $output[] = 'second';
        }, 20);
        $bus->addAction('test_action', function () use (&$output) {
            $output[] = 'first';
        }, 5);

        $bus->doAction('test_action');
        $this->assertEquals(['first', 'second'], $output);

        $bus->addFilter('test_filter', function ($text) {
            return $text . ' World';
        }, 10);
        $bus->addFilter('test_filter', function ($text) {
            return 'Hello ' . $text;
        }, 5);

        $result = $bus->applyFilters('test_filter', 'Forum');
        $this->assertEquals('Hello Forum World', $result);
    }

    public function testUiHookRendererExecution(): void
    {
        $bus = new HookBus();
        $bus->addAction('ui.header_menu', function () {
            echo '<div data-plugin-nav>Link</div>';
        });

        $bus->addFilter('ui.filter.header_menu', function ($html) {
            return $html . '<!-- end -->';
        });

        $renderer = new UiHookRenderer($bus);
        $rendered = $renderer->render('header_menu');

        $this->assertStringContainsString('data-plugin-nav', $rendered);
        $this->assertStringContainsString('<!-- end -->', $rendered);
    }
}
