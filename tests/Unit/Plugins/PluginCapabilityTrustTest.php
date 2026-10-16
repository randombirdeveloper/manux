<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Plugins\CapabilityEnforcer;
use App\Plugins\Exceptions\PluginCapabilityException;
use App\Plugins\PluginCapability;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionType;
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

    public function testExtensionManifestCapabilities(): void
    {
        $manifest = new ExtensionManifest(
            id: 'custom_plugin',
            name: 'Custom Plugin',
            type: ExtensionType::PLUGIN,
            version: '1.2.0',
            capabilities: ['database', 'admin_routes']
        );

        self::assertSame('custom_plugin', $manifest->getId());
        self::assertSame('1.2.0', $manifest->getVersion());
        self::assertTrue($manifest->hasCapability(PluginCapability::DATABASE->value));
        self::assertTrue($manifest->hasCapability('admin_routes'));
        self::assertFalse($manifest->hasCapability(PluginCapability::NETWORK->value));
        self::assertSame('4.0', $manifest->getContractVersion());
    }

    public function testCapabilityEnforcerAllowsDeclaredCapabilities(): void
    {
        $manifest = new ExtensionManifest(
            id: 'secure_plugin',
            name: 'Secure Plugin',
            type: ExtensionType::PLUGIN,
            capabilities: ['database', 'queue']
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
        $manifest = new ExtensionManifest(
            id: 'restricted_plugin',
            name: 'Restricted Plugin',
            type: ExtensionType::PLUGIN,
            capabilities: ['database']
        );

        $enforcer = new CapabilityEnforcer();

        $this->expectException(PluginCapabilityException::class);
        $enforcer->assertNetworkAccess($manifest);
    }
}
