<?php

declare(strict_types=1);

namespace Tests\Integration\Extension;

use Framework\Adapter\State\InMemoryExtensionStateStore;
use Framework\Engine\ExtensionStateResolver;
use Framework\Engine\ManifestHydrator;
use PHPUnit\Framework\TestCase;

final class ExtensionStateEnvironmentOverlayTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_ENV['EXTENSIONS_ENABLED']);
        putenv('EXTENSIONS_ENABLED');
    }

    public function testExplicitDisabledStateWinsOverEnvironmentDefault(): void
    {
        $_ENV['EXTENSIONS_ENABLED'] = 'sample_plugin';
        $manifest = (new ManifestHydrator())->hydrate([
            'id' => 'sample_plugin',
            'type' => 'plugin',
            'provider' => 'Example\\SampleProvider',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
        ]);
        $stateStore = new InMemoryExtensionStateStore(['sample_plugin' => false]);

        $snapshot = (new ExtensionStateResolver($stateStore))->resolve([$manifest]);

        self::assertNotContains('sample_plugin', $snapshot->getActiveIds());
    }
}
