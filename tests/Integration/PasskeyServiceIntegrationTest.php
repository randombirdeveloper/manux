<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Auth\WebAuthn\PasskeyService;
use App\Core\FileLoader;
use App\Core\Path;
use App\Database\Connection;
use PHPUnit\Framework\TestCase;

final class PasskeyServiceIntegrationTest extends TestCase
{
    private Connection $connection;
    private PasskeyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = FileLoader::load(Path::base('database/migrations/135_create_passkey_credentials_table.php'));
        $migration->up($pdo);

        $pdo->exec("DELETE FROM passkey_challenge_tokens WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM user_passkey_credentials WHERE tenant_id = 'default'");

        $repo = new \App\Infrastructure\Persistence\DatabasePasskeyRepository($this->connection);
        $this->service = new PasskeyService($repo);

    }

    public function testGenerateRegisterOptionsAndVerifyCredential(): void
    {
        $options = $this->service->generateRegisterOptions(1, 'shinji_ikari', 'Shinji', 'default');

        self::assertArrayHasKey('challenge', $options);
        self::assertNotEmpty($options['challenge']);
        self::assertSame('shinji_ikari', $options['user']['name']);
        self::assertNotEmpty($options['pubKeyCredParams']);

        $credential = $this->service->verifyAndSaveCredential(
            1,
            'cred_id_abc123',
            'base64_mock_public_key',
            $options['challenge'],
            'MacBook Touch ID',
            'default'
        );

        self::assertGreaterThan(0, $credential['id']);
        self::assertSame('cred_id_abc123', $credential['credential_id']);
        self::assertSame('MacBook Touch ID', $credential['device_name']);
    }

    public function testGenerateLoginOptionsAndVerifyAssertion(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO user_passkey_credentials (tenant_id, user_id, credential_id, public_key, counter, device_name, created_at, updated_at) VALUES ('default', 2, 'cred_login_test', 'pubkey_xyz', 0, 'YubiKey 5', '$now', '$now')");

        $loginOptions = $this->service->generateLoginOptions(2, 'default');
        self::assertNotEmpty($loginOptions['challenge']);
        self::assertNotEmpty($loginOptions['allowCredentials']);

        $assertionResult = $this->service->verifyLoginAssertion('cred_login_test', $loginOptions['challenge'], 'default');
        self::assertTrue($assertionResult['success']);
        self::assertSame(2, $assertionResult['user_id']);
    }

    public function testGetUserPasskeysAndDeletePasskey(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO user_passkey_credentials (tenant_id, user_id, credential_id, public_key, counter, device_name, created_at, updated_at) VALUES ('default', 3, 'cred_list_test', 'pubkey', 0, 'iPhone FaceID', '$now', '$now')");
        $passkeyId = (int)$pdo->lastInsertId();

        $passkeys = $this->service->getUserPasskeys(3, 'default');
        self::assertCount(1, $passkeys);
        self::assertSame('iPhone FaceID', $passkeys[0]['device_name']);

        $deleted = $this->service->deletePasskey(3, $passkeyId, 'default');
        self::assertTrue($deleted);

        $emptyPasskeys = $this->service->getUserPasskeys(3, 'default');
        self::assertEmpty($emptyPasskeys);
    }

    public function testVerifyLoginAssertionRejectsInvalidCryptographicSignature(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO user_passkey_credentials (tenant_id, user_id, credential_id, public_key, counter, device_name, created_at, updated_at) VALUES ('default', 4, 'cred_sig_test', '-----BEGIN PUBLIC KEY-----\nMFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAE\n-----END PUBLIC KEY-----', 0, 'YubiKey', '$now', '$now')");

        $loginOptions = $this->service->generateLoginOptions(4, 'default');
        $this->expectException(\InvalidArgumentException::class);
        $this->service->verifyLoginAssertion('cred_sig_test', $loginOptions['challenge'], 'default', 'bad_sig', 'bad_auth', 'bad_client');
    }
}
