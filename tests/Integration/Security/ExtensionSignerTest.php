<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Console\Commands\Extension\ExtensionSignCommand;
use App\Security\ExtensionSigner;
use PHPUnit\Framework\TestCase;

final class ExtensionSignerTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . '/manux_signer_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tempDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $fileinfo) {
                $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                $todo($fileinfo->getRealPath());
            }
            rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    public function testGenerateKeyPairAndSignVerify(): void
    {
        $signer = new ExtensionSigner();
        $keys = $signer->generateKeyPair();

        self::assertNotEmpty($keys['publicKey']);
        self::assertNotEmpty($keys['secretKey']);

        file_put_contents($this->tempDir . '/src.php', '<?php echo "test";');
        $manifest = [
            'id' => 'test-ext',
            'version' => '1.0.0',
            'name' => 'Test Extension',
        ];

        $signer->signPackage($this->tempDir, $manifest, $keys['secretKey'], 'test-key-1');

        self::assertArrayHasKey('integrity', $manifest);
        self::assertContains($manifest['integrity']['algorithm'], ['ed25519', 'sha256-rsa']);
        self::assertSame('test-key-1', $manifest['integrity']['keyId']);

        $customSigner = new ExtensionSigner(['test-key-1' => $keys['publicKey']]);
        self::assertTrue($customSigner->verifyPackage($this->tempDir, $manifest));
    }

    public function testVerificationFailsWhenFileTampered(): void
    {
        $signer = new ExtensionSigner();
        $keys = $signer->generateKeyPair();

        file_put_contents($this->tempDir . '/plugin.php', '<?php return 1;');
        $manifest = [
            'id' => 'tamper-test',
            'version' => '1.0.0',
        ];

        $signer->signPackage($this->tempDir, $manifest, $keys['secretKey'], 'tamper-key');

        $verifier = new ExtensionSigner(['tamper-key' => $keys['publicKey']]);
        self::assertTrue($verifier->verifyPackage($this->tempDir, $manifest));

        file_put_contents($this->tempDir . '/plugin.php', '<?php return 2;');
        self::assertFalse($verifier->verifyPackage($this->tempDir, $manifest));
    }

    public function testVerificationFailsForRevokedKey(): void
    {
        $signer = new ExtensionSigner();
        $keys = $signer->generateKeyPair();

        file_put_contents($this->tempDir . '/code.php', '<?php echo 1;');
        $manifest = ['id' => 'revoked-test', 'version' => '1.0.0'];

        $signer->signPackage($this->tempDir, $manifest, $keys['secretKey'], 'revoked-key-id');

        $verifier = new ExtensionSigner(['revoked-key-id' => $keys['publicKey']], ['revoked-key-id']);
        self::assertFalse($verifier->verifyPackage($this->tempDir, $manifest));
    }

    public function testSignCommandPreservesCompleteManifest(): void
    {
        $keys = (new ExtensionSigner())->generateKeyPair();
        $keyPath = $this->tempDir . '/private.pem';
        $manifestPath = $this->tempDir . '/extension.json';
        file_put_contents($keyPath, $keys['secretKey']);
        file_put_contents($manifestPath, json_encode([
            'id' => 'sign_command_test',
            'name' => 'Sign Command Test',
            'version' => '1.0.0',
        ], JSON_THROW_ON_ERROR));

        ob_start();
        $status = (new ExtensionSignCommand())->execute([
            $this->tempDir,
            '--key=' . $keyPath,
            '--key-id=command-key',
        ]);
        ob_end_clean();

        $signed = json_decode((string)file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(0, $status);
        self::assertSame('sign_command_test', $signed['id']);
        self::assertSame('Sign Command Test', $signed['name']);
        self::assertSame('command-key', $signed['integrity']['keyId']);
    }
}
