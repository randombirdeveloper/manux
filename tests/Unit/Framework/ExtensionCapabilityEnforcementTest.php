<?php

declare(strict_types=1);

namespace Tests\Unit\Framework;

use App\Core\Container;
use Framework\Engine\ExtensionRegistrationContext;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ExtensionCapabilityEnforcementTest extends TestCase
{
    public function testAllowsDeclaredCapability(): void
    {
        $container = new Container();
        $context = new ExtensionRegistrationContext($container, 'test_ext', '/tmp', ['filesystem', 'routes']);

        $context->requireCapability('filesystem');
        $context->requireCapability('routes');

        $this->assertSame('test_ext', $context->extensionId());
    }

    public function testThrowsWhenRequiredCapabilityMissing(): void
    {
        $container = new Container();
        $context = new ExtensionRegistrationContext($container, 'untrusted_ext', '/tmp', ['routes']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Extension [untrusted_ext] lacks required capability [database].');

        $context->requireCapability('database');
    }

    public function testAllowsAnyCapabilityWhenCapabilitiesNullForBackwardCompatibility(): void
    {
        $container = new Container();
        $context = new ExtensionRegistrationContext($container, 'legacy_ext', '/tmp', null);

        $context->requireCapability('anything');

        $this->assertSame('legacy_ext', $context->extensionId());
    }
}
