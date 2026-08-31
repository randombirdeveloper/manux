<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Navigation\SidebarConfig;
use PHPUnit\Framework\TestCase;

final class AdminNavigationContractTest extends TestCase
{
    public function testEveryNavigationTargetIsCanonicalReadableAndPermissionProtected(): void
    {
        $registry = require dirname(__DIR__, 2) . '/routes/route_registry.php';
        $violations = [];

        foreach ((new SidebarConfig())->getSections() as $section) {
            foreach ($section['items'] as $item) {
                $this->validateItem($item, $registry, $violations);
                foreach ($item['children'] ?? [] as $child) {
                    $this->validateItem($child, $registry, $violations);
                }
            }
        }

        self::assertSame([], $violations);
    }

    private function validateItem(array $item, array $registry, array &$violations): void
    {
        $route = (string)($item['route'] ?? '');
        $definition = $registry[$route] ?? null;
        if (!is_array($definition)) {
            $violations[] = $route . ':missing';
            return;
        }
        if (!in_array('GET', $definition['methods'] ?? [], true)) {
            $violations[] = $route . ':method';
        }
        if ((string)($definition['permission'] ?? '') === '') {
            $violations[] = $route . ':permission';
        }
    }
}
