<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Plugins\CapabilityEnforcer;
use App\Plugins\Exceptions\PluginCapabilityException;
use App\Plugins\PluginCapability;
use App\Plugins\PluginManifest;
use PHPUnit\Framework\TestCase;

final class PluginCapabilityTrustTest extends TestCase
{
    public function testPluginCapabilityEnumLabelsAndBadges(): void
    {
        $db = PluginCapability::DATABASE;
        self::assertSame('database', $db->value);
        self::assertNotEmpty($db->label());
        self::assertNotEmpty($db->badgeColor());

        $network = PluginCapability::NETWORK;
        self::assertSame('network', $network->value);
        self::assertNotEmpty($network->label());

        $admin = PluginCapability::ADMIN_ROUTES;
        self::assertSame('admin_routes', $admin->value);
        self::assertNotEmpty($admin->label());
    }

    public function testPluginManifestParsing(): void
    {
        $manifest = new PluginManifest(
            'custom_plugin',
            'Custom Plugin',
            'plugin',
            '1.2.0',
            '1.0',
            '1.0.0',
            ['database', 'admin_routes']
        );

        self::assertSame('custom_plugin', $manifest->getId());
        self::assertSame('1.2.0', $manifest->getVersion());
        self::assertTrue($manifest->hasCapability(PluginCapability::DATABASE));
        self::assertTrue($manifest->hasCapability('admin_routes'));
        self::assertFalse($manifest->hasCapability(PluginCapability::NETWORK));
        self::assertTrue($manifest->isCompatibleWith('1.0.0'));
        self::assertTrue($manifest->isCompatibleWith('2.5.0'));
        self::assertFalse($manifest->isCompatibleWith('0.9.0'));
    }

    public function testCapabilityEnforcerAllowsDeclaredCapabilities(): void
    {
        $manifest = new PluginManifest(
            'secure_plugin',
            'Secure Plugin',
            'plugin',
            '1.0.0',
            '1.0',
            '1.0.0',
            ['database', 'queue']
        );

        $enforcer = new CapabilityEnforcer();
        self::assertTrue($enforcer->canPerform($manifest, PluginCapability::DATABASE));
        self::assertTrue($enforcer->canPerform($manifest, PluginCapability::QUEUE));
        self::assertFalse($enforcer->canPerform($manifest, PluginCapability::NETWORK));

        $enforcer->assertDatabaseAccess($manifest);
        $enforcer->assertQueueAccess($manifest);
    }

    public function testCapabilityEnforcerThrowsExceptionOnMissingCapability(): void
    {
        $manifest = new PluginManifest(
            'restricted_plugin',
            'Restricted Plugin',
            'plugin',
            '1.0.0',
            '1.0',
            '1.0.0',
            ['database']
        );

        $enforcer = new CapabilityEnforcer();

        $this->expectException(PluginCapabilityException::class);
        $enforcer->assertNetworkAccess($manifest);
    }

    public function testManifestChecksumVerification(): void
    {
        $manifest = new PluginManifest(
            'test_plugin',
            'Test Plugin',
            'plugin',
            '1.0.0',
            '1.0',
            '1.0.0',
            ['database'],
            null
        );

        self::assertTrue($manifest->verifyChecksum(__DIR__));
    }
}
