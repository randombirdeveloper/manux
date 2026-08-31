<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class DestructiveRouteMethodContractTest extends TestCase
{
    public function testDestructiveAdminRoutesUseDeleteSemantics(): void
    {
        $registry = require dirname(__DIR__, 2) . '/routes/route_registry.php';
        $violations = [];

        foreach ($registry as $name => $definition) {
            if (!str_starts_with($name, 'admin.')) {
                continue;
            }
            if (preg_match('/\.(delete|destroy|revoke|uninstall)$/', $name) !== 1) {
                continue;
            }
            if (($definition['methods'] ?? []) !== ['DELETE']) {
                $violations[] = $name;
            }
        }

        self::assertSame([], $violations);
    }
}
