<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\View\Theme\StyleRegistry;
use App\View\Theme\StyleScopeDefaults;
use PHPUnit\Framework\TestCase;

final class AssetScopeContractTest extends TestCase
{
    public function testAllJsHandlesHaveDeferOrModule(): void
    {
        $handles = StyleRegistry::getDefaults();
        $nonCompliant = [];

        foreach ($handles as $handleName => $definition) {
            if (($definition['type'] ?? '') !== 'js') {
                continue;
            }

            $attrs = $definition['attributes'] ?? [];
            $hasDefer = isset($attrs['defer']);
            $hasModule = ($attrs['type'] ?? '') === 'module';

            if (!$hasDefer && !$hasModule) {
                $nonCompliant[] = $handleName;
            }
        }

        self::assertEmpty($nonCompliant, 'Found JS handles without defer or type=module: ' . implode(', ', $nonCompliant));
    }

    public function testAdminOnlyScriptsAreNotEnqueuedInForumScope(): void
    {
        $enqueuedStyles = [];
        $enqueuedScripts = [];
        $enqueuedList = [];
        $enqueue = function (string $handle) use (&$enqueuedList): void {
            $enqueuedList[] = $handle;
        };

        $scopeDefaults = new StyleScopeDefaults();
        $scopeDefaults->loadDefaults('forum', $enqueuedStyles, $enqueuedScripts, $enqueue);

        self::assertNotContains('admin_custom_select_js', $enqueuedList);
        self::assertNotContains('admin_sidebar_js', $enqueuedList);
        self::assertNotContains('admin_table_export_js', $enqueuedList);
    }
}
