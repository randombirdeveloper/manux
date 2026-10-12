<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Events\Hook;
use App\Plugins\PluginHookDispatcher;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HookCircuitBreakerTest extends TestCase
{
    protected function tearDown(): void
    {
        Hook::clear();
    }

    public function testHookActionCatchesAndIsolatesException(): void
    {
        $executedSecond = false;

        Hook::addAction('test.action', function (): void {
            throw new RuntimeException('Intentional hook action failure');
        }, 10);

        Hook::addAction('test.action', function () use (&$executedSecond): void {
            $executedSecond = true;
        }, 20);

        Hook::doAction('test.action');

        self::assertTrue($executedSecond);
    }

    public function testHookFilterPreservesValueOnException(): void
    {
        Hook::addFilter('test.filter', function (string $val): string {
            throw new RuntimeException('Intentional filter failure');
        }, 10);

        Hook::addFilter('test.filter', function (string $val): string {
            return $val . '_processed';
        }, 20);

        $result = Hook::applyFilters('test.filter', 'initial');

        self::assertSame('initial_processed', $result);
    }

    public function testPluginHookDispatcherIsolatesExceptions(): void
    {
        $dispatcher = new PluginHookDispatcher();
        $actionDone = false;

        $dispatcher->addAction('plugin.action', function (): void {
            throw new RuntimeException('Plugin action failed');
        }, 5);

        $dispatcher->addAction('plugin.action', function () use (&$actionDone): void {
            $actionDone = true;
        }, 10);

        $dispatcher->doAction('plugin.action');
        self::assertTrue($actionDone);

        $dispatcher->addFilter('plugin.filter', function (string $val): string {
            throw new RuntimeException('Plugin filter failed');
        }, 5);

        $dispatcher->addFilter('plugin.filter', function (string $val): string {
            return $val . '_ok';
        }, 10);

        $filterResult = $dispatcher->applyFilters('plugin.filter', 'hello');
        self::assertSame('hello_ok', $filterResult);
    }
}
