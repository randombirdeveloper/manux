<?php

declare(strict_types=1);

namespace Tests\Integration\Extension;

use App\Exceptions\SecurityConfigurationException;
use App\Services\Extension\ExtensionSecurityPolicy;
use PHPUnit\Framework\TestCase;

final class ExtensionSecurityPolicyTest extends TestCase
{
    private string $packageDir;

    protected function setUp(): void
    {
        $this->packageDir = sys_get_temp_dir() . '/extension_policy_' . bin2hex(random_bytes(6));
        mkdir($this->packageDir, 0755, true);
    }

    protected function tearDown(): void
    {
        @unlink($this->packageDir . '/extension.json');
        @rmdir($this->packageDir);
    }

    public function testUnsignedPackageIsRejectedByDefault(): void
    {
        $this->expectException(SecurityConfigurationException::class);

        (new ExtensionSecurityPolicy())->assertAllowed($this->packageDir, [
            'id' => 'unsigned_extension',
            'contractVersion' => '4.0',
        ]);
    }

    public function testUnsignedPackageCanBeEnabledExplicitly(): void
    {
        $verdict = (new ExtensionSecurityPolicy(true))->assertAllowed($this->packageDir, [
            'id' => 'unsigned_extension',
            'contractVersion' => '4.0',
        ]);

        self::assertSame('unsigned', $verdict->status);
    }

    public function testUnsignedSettingDoesNotPermitInvalidSignature(): void
    {
        $this->expectException(SecurityConfigurationException::class);

        (new ExtensionSecurityPolicy(true))->assertAllowed($this->packageDir, [
            'id' => 'forged_extension',
            'contractVersion' => '4.0',
            'integrity' => [
                'keyId' => 'unknown-key',
                'payloadDigest' => str_repeat('0', 64),
                'signature' => base64_encode('forged'),
            ],
        ]);
    }
}
