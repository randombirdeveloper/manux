<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Auth\JwtManager;
use App\Auth\WebAuthn\PasskeyService;
use App\Database\Connection;
use App\Http\Controllers\Api\V1\PasskeyApiController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

final class PasskeyApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private PasskeyApiController $controller;
    private PasskeyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = \App\Core\FileLoader::load('database/migrations/135_create_passkey_credentials_table.php');
        $migration->up($pdo);

        $pdo->exec("DELETE FROM passkey_challenge_tokens WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM user_passkey_credentials WHERE tenant_id = 'default'");

        $repo = new \App\Infrastructure\Persistence\DatabasePasskeyRepository($this->connection);
        $this->service = new PasskeyService($repo);
        $jwtManager = new JwtManager('test_secret_key_1234567890123456');
        $this->controller = new PasskeyApiController($this->service, $jwtManager);

    }

    public function testRegisterOptionsAndVerifyEndpoints(): void
    {
        $optRequest = (new Psr7Request('POST', '/api/v1/auth/passkey/register/options'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('auth_username', 'asuka_langley')
            ->withAttribute('tenant_id', 'default');

        $optResponse = $this->controller->registerOptions($optRequest);
        self::assertSame(200, $optResponse->getStatusCode());

        $optBody = json_decode((string)$optResponse->getBody(), true);
        self::assertTrue($optBody['success']);
        $challenge = $optBody['data']['challenge'];

        $verifyRequest = (new Psr7Request('POST', '/api/v1/auth/passkey/register/verify'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'credential_id' => 'api_cred_100',
                'public_key' => 'mock_public_key_data',
                'challenge' => $challenge,
                'device_name' => 'Chrome Passkey',
            ]);

        $verifyResponse = $this->controller->registerVerify($verifyRequest);
        self::assertSame(200, $verifyResponse->getStatusCode());

        $verifyBody = json_decode((string)$verifyResponse->getBody(), true);
        self::assertTrue($verifyBody['success']);
        self::assertSame('api_cred_100', $verifyBody['data']['credential_id']);
    }

    public function testLoginOptionsAndVerifyEndpoints(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO user_passkey_credentials (tenant_id, user_id, credential_id, public_key, counter, device_name, created_at, updated_at) VALUES ('default', 5, 'api_login_cred', 'pubkey', 0, 'Windows Hello', '$now', '$now')");

        $optRequest = (new Psr7Request('POST', '/api/v1/auth/passkey/login/options'))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('auth_user_id', 5);

        $optResponse = $this->controller->loginOptions($optRequest);
        self::assertSame(200, $optResponse->getStatusCode());

        $optBody = json_decode((string)$optResponse->getBody(), true);
        $challenge = $optBody['data']['challenge'];

        $verifyRequest = (new Psr7Request('POST', '/api/v1/auth/passkey/login/verify'))
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'credential_id' => 'api_login_cred',
                'challenge' => $challenge,
            ]);

        $verifyResponse = $this->controller->loginVerify($verifyRequest);
        self::assertSame(200, $verifyResponse->getStatusCode());

        $verifyBody = json_decode((string)$verifyResponse->getBody(), true);
        self::assertTrue($verifyBody['success']);
        self::assertSame(5, $verifyBody['data']['user_id']);
    }

    public function testListAndDeleteEndpoints(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO user_passkey_credentials (tenant_id, user_id, credential_id, public_key, counter, device_name, created_at, updated_at) VALUES ('default', 7, 'cred_del', 'pk', 0, 'YubiKey', '$now', '$now')");
        $credId = (int)$pdo->lastInsertId();

        $listRequest = (new Psr7Request('GET', '/api/v1/auth/passkey/list'))
            ->withAttribute('auth_user_id', 7)
            ->withAttribute('tenant_id', 'default');

        $listResponse = $this->controller->list($listRequest);
        self::assertSame(200, $listResponse->getStatusCode());
        $listBody = json_decode((string)$listResponse->getBody(), true);
        self::assertCount(1, $listBody['data']['passkeys']);

        $delRequest = (new Psr7Request('DELETE', '/api/v1/auth/passkey/' . $credId))
            ->withAttribute('auth_user_id', 7)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $credId);

        $delResponse = $this->controller->delete($delRequest);
        self::assertSame(200, $delResponse->getStatusCode());
    }
}
