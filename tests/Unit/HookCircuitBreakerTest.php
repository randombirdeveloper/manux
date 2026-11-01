<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Events\Hook;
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

    public function testRemoveHooksByOwnerRemovesOnlyOwnedActionsAndFilters(): void
    {
        $keptRan = false;
        $removedRan = false;

        Hook::addAction('test.owner', function () use (&$removedRan): void {
            $removedRan = true;
        }, 5, 'plugin_a');

        Hook::addAction('test.owner', function () use (&$keptRan): void {
            $keptRan = true;
        }, 10, 'plugin_b');

        Hook::addFilter('test.owner.filter', fn (string $v): string => $v . '_a', 5, 'plugin_a');
        Hook::addFilter('test.owner.filter', fn (string $v): string => $v . '_b', 10, 'plugin_b');

        Hook::removeHooksByOwner('plugin_a');

        Hook::doAction('test.owner');
        self::assertFalse($removedRan);
        self::assertTrue($keptRan);

        $result = Hook::applyFilters('test.owner.filter', 'val');
        self::assertSame('val_b', $result);
    }
}
