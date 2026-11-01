<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Domain\Entities\ServiceEndpointOverride;
use App\Domain\Enums\HttpMethod;
use App\Domain\Enums\NotificationChannel;
use App\Domain\Enums\RouteScope;
use App\Domain\Enums\SecretKey;
use App\Domain\Enums\SettingKey;
use App\Domain\Enums\SystemCapability;
use App\Domain\Enums\UserStatus;
use App\Infrastructure\Persistence\DatabaseEndpointOverrideRepository;
use App\Infrastructure\Security\EnvironmentSecretProvider;
use App\Infrastructure\Security\NetworkSecurityPolicy;
use PHPUnit\Framework\TestCase;

final class NetworkSecurityAndSecretTest extends TestCase
{
    public function testNetworkSecurityPolicyLocalHostDetection(): void
    {
        $this->assertTrue(NetworkSecurityPolicy::isLocalHost('localhost'));
        $this->assertTrue(NetworkSecurityPolicy::isLocalHost('127.0.0.1'));
        $this->assertTrue(NetworkSecurityPolicy::isLocalHost('::1'));
        $this->assertTrue(NetworkSecurityPolicy::isLocalHost('app.test'));
        $this->assertTrue(NetworkSecurityPolicy::isLocalHost('myforum.local'));

        $this->assertFalse(NetworkSecurityPolicy::isLocalHost('google.com'));
        $this->assertFalse(NetworkSecurityPolicy::isLocalHost('api.openai.com'));
    }

    public function testNetworkSecurityPolicyBlockedMetadataDetection(): void
    {
        $this->assertTrue(NetworkSecurityPolicy::isBlockedMetadataHost('localhost'));
        $this->assertTrue(NetworkSecurityPolicy::isBlockedMetadataHost('metadata.google.internal'));
        $this->assertTrue(NetworkSecurityPolicy::isBlockedMetadataHost('169.254.169.254'));

        $this->assertFalse(NetworkSecurityPolicy::isBlockedMetadataHost('api.github.com'));
    }

    public function testNetworkSecurityPolicyPrivateOrReservedHostDetection(): void
    {
        $this->assertTrue(NetworkSecurityPolicy::isPrivateOrReservedHost('localhost'));
        $this->assertTrue(NetworkSecurityPolicy::isPrivateOrReservedHost('127.0.0.1'));
        $this->assertTrue(NetworkSecurityPolicy::isPrivateOrReservedHost('10.0.0.5'));
        $this->assertTrue(NetworkSecurityPolicy::isPrivateOrReservedHost('192.168.1.1'));
        $this->assertTrue(NetworkSecurityPolicy::isPrivateOrReservedHost('metadata.google.internal'));

        $this->assertFalse(NetworkSecurityPolicy::isPrivateOrReservedHost('api.github.com'));
        $this->assertFalse(NetworkSecurityPolicy::isPrivateOrReservedHost('discord.com'));
    }

    public function testEnvironmentSecretProviderRetrievalAndSummary(): void
    {
        $_ENV['TEST_KEY_FOR_SECRET'] = 'secret_test_value_123';
        $provider = EnvironmentSecretProvider::getInstance();

        $this->assertSame('secret_test_value_123', $provider->getSecret('TEST_KEY_FOR_SECRET'));
        $this->assertTrue($provider->hasSecret('TEST_KEY_FOR_SECRET'));
        $this->assertFalse($provider->hasSecret('NON_EXISTENT_SECRET_XYZ'));

        $summary = $provider->getMaskedSummary();
        $this->assertIsArray($summary);
        $this->assertArrayHasKey(SecretKey::APP_KEY->value, $summary);
        $this->assertArrayNotHasKey('raw_value', $summary[SecretKey::APP_KEY->value]);

        unset($_ENV['TEST_KEY_FOR_SECRET']);
    }

    public function testDomainEnumsHaveExpectedCases(): void
    {
        $this->assertContains('system.root', SystemCapability::values());
        $this->assertContains('site.name', SettingKey::values());
        $this->assertContains('GET', HttpMethod::values());
        $this->assertContains('public', RouteScope::values());
        $this->assertContains('database', NotificationChannel::values());
        $this->assertSame(1, UserStatus::ACTIVE->value);
        $this->assertSame('active', UserStatus::ACTIVE->toLegacyString());
    }

    public function testDatabaseEndpointOverrideRepositoryCrud(): void
    {
        $repo = new DatabaseEndpointOverrideRepository(
            $this->createMock(\App\Application\Contracts\EntityStoreInterface::class)
        );

        $this->assertNull($repo->findOverride('openai_custom_xyz', 'v1', null));
        $this->assertSame([], $repo->findByService('openai_custom_xyz', null));
        $this->assertGreaterThanOrEqual(1, $repo->getRevision(null));
        $this->assertTrue($repo->delete(999999));
    }
}
