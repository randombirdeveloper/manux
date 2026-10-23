<?php

declare(strict_types=1);

namespace Tests\Integration\Marketplace;

use Marketplace\Application\MarketplaceAuthService;
use Marketplace\Application\MarketplaceCatalogService;
use Marketplace\Database\Migrations\CreateMarketplaceTables;
use Marketplace\Http\MarketplaceApiHandler;
use PDO;
use PHPUnit\Framework\TestCase;

final class MarketplaceApiTest extends TestCase
{
    private PDO $pdo;
    private MarketplaceApiHandler $api;
    private MarketplaceAuthService $authService;
    private MarketplaceCatalogService $catalogService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $migration = new CreateMarketplaceTables();
        $migration->up($this->pdo);

        $this->authService = new MarketplaceAuthService($this->pdo);
        $this->catalogService = new MarketplaceCatalogService($this->pdo);
        $this->api = new MarketplaceApiHandler($this->authService, $this->catalogService);
    }

    public function testUserRegistrationAndLogin(): void
    {
        $regResponse = $this->api->handleRequest('POST', '/v1/auth/register', [], [], [
            'email' => 'dev@example.com',
            'username' => 'testdev',
            'password' => 'SecurePass123!',
        ]);

        self::assertSame(201, $regResponse['status']);
        self::assertSame('testdev', $regResponse['body']['data']['username']);

        $loginResponse = $this->api->handleRequest('POST', '/v1/auth/login', [], [], [
            'username' => 'testdev',
            'password' => 'SecurePass123!',
        ]);

        self::assertSame(200, $loginResponse['status']);
        self::assertSame('testdev', $loginResponse['body']['data']['username']);
    }

    public function testTokenCreationAndAuthorization(): void
    {
        $reg = $this->authService->register('tokenuser@example.com', 'tokenuser', 'Pass123456!');
        $token = $this->authService->createToken($reg['id'], $reg['publisher_id'], 'CLI Token', ['publisher:write', 'catalog:read']);

        $headers = ['Authorization' => 'Bearer ' . $token['token']];

        $extResponse = $this->api->handleRequest('POST', '/v1/publisher/extensions', $headers, [], [
            'slug' => 'sample-extension',
            'name' => 'Sample Extension',
            'description' => 'A test extension',
            'category' => 'utilities',
            'repository_url' => 'https://github.com/manux/sample-extension',
        ]);

        self::assertSame(201, $extResponse['status']);
        self::assertSame('sample-extension', $extResponse['body']['data']['slug']);

        $catalogResponse = $this->api->handleRequest('GET', '/v1/catalog/extensions', [], ['q' => 'Sample'], null);
        self::assertSame(200, $catalogResponse['status']);
        self::assertCount(1, $catalogResponse['body']['data']);
        self::assertSame('sample-extension', $catalogResponse['body']['data'][0]['slug']);
    }

    public function testProblemDetailsOnNotFoundAndInvalidRequests(): void
    {
        $response = $this->api->handleRequest('GET', '/v1/catalog/extensions/non-existent-slug', [], [], null);
        self::assertSame(404, $response['status']);
        self::assertSame('Not Found', $response['body']['title']);
        self::assertStringContainsString('non-existent-slug', $response['body']['detail']);

        $reg = $this->authService->register('regular@example.com', 'regularuser', 'Pass123456!');
        $token = $this->authService->createToken($reg['id'], $reg['publisher_id'], 'Dev Token', ['catalog:read']);
        $modRes = $this->api->handleRequest('POST', '/v1/moderation/submissions/1/approve', ['Authorization' => 'Bearer ' . $token['token']], [], []);
        self::assertSame(403, $modRes['status']);
    }
}
