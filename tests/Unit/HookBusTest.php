<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Events\HookBus;
use PHPUnit\Framework\TestCase;

class HookBusTest extends TestCase
{
    private HookBus $hookBus;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hookBus = new HookBus();
    }

    public function testActionHooksExecutionOrder(): void
    {
        $executionOrder = [];

        $this->hookBus->addAction('user_created', function ($user) use (&$executionOrder) {
            $executionOrder[] = 'second_' . $user;
        }, 20);

        $this->hookBus->addAction('user_created', function ($user) use (&$executionOrder) {
            $executionOrder[] = 'first_' . $user;
        }, 10);

        $this->hookBus->doAction('user_created', 'John');

        $this->assertEquals(['first_John', 'second_John'], $executionOrder);
    }

    public function testFilterHooksModification(): void
    {
        $this->hookBus->addFilter('content_title', function (string $title) {
            return strtoupper($title);
        }, 10);

        $this->hookBus->addFilter('content_title', function (string $title) {
            return '[PREFIX] ' . $title;
        }, 20);

        $result = $this->hookBus->applyFilters('content_title', 'hello world');

        $this->assertEquals('[PREFIX] HELLO WORLD', $result);
    }

    public function testClearHooksResetsAll(): void
    {
        $executed = false;
        $this->hookBus->addAction('test_event', function () use (&$executed) {
            $executed = true;
        });

        $this->hookBus->clearHooks();
        $this->hookBus->doAction('test_event');

        $this->assertFalse($executed);
    }
}
