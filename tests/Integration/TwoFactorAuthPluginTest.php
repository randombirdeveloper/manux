<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Psr7Request;
use App\Plugins\TwoFactorAuthPlugin\Controllers\TwoFactorAuthController;
use App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService;
use App\Plugins\TwoFactorAuthPlugin\TwoFactorAuthPlugin;
use PHPUnit\Framework\TestCase;

final class TwoFactorAuthPluginTest extends TestCase
{
    private Connection $connection;
    private TwoFactorAuthService $service;
    private TwoFactorAuthController $controller;
    private TwoFactorAuthPlugin $plugin;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $repo = new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseTwoFactorAuthRepository($em);
        $this->service = new TwoFactorAuthService($repo);
        $this->controller = new TwoFactorAuthController(null, null, $this->service);
        $this->plugin = new TwoFactorAuthPlugin();
        $this->plugin->boot(Container::getInstance());

        Container::getInstance()->instance(Connection::class, $this->connection);
        Container::getInstance()->instance(\App\Modules\IdentityAccess\Domain\Repository\TwoFactorAuthRepositoryInterface::class, $repo);
        Container::getInstance()->instance(TwoFactorAuthService::class, $this->service);

        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO users (id, username, email, password_hash, created_at, updated_at) VALUES (42, 'user42', 'u42@test.com', 'hash', datetime('now'), datetime('now'))");
        $pdo->exec("INSERT INTO users (id, username, email, password_hash, created_at, updated_at) VALUES (101, 'user101', 'u101@test.com', 'hash', datetime('now'), datetime('now'))");
    }

    public function testTwoFactorPluginLifecycle(): void
    {
        $this->assertSame('two_factor_auth', $this->plugin->getSlug());
        $this->assertNotEmpty($this->plugin->getName());
        $this->assertNotEmpty($this->plugin->getAuthor());
        $this->assertNotEmpty($this->plugin->getDescription());
        $this->assertCount(1, $this->plugin->getMigrations());

        $this->plugin->boot(Container::getInstance());
        $this->assertTrue(TwoFactorAuthPlugin::isAttached());

        $this->plugin->detach();
        $this->assertFalse(TwoFactorAuthPlugin::isAttached());
    }

    public function testTwoFactorServiceCrudAndSecretGeneration(): void
    {
        $userId = 42;
        $this->assertFalse($this->service->isEnabled($userId));

        $secret = $this->service->generateSecret();
        $this->assertSame(16, strlen($secret));

        $recoveryCodes = $this->service->generateRecoveryCodes(8);
        $this->assertCount(8, $recoveryCodes);

        $this->service->enableTwoFactor($userId, $secret, $recoveryCodes);
        $this->assertTrue($this->service->isEnabled($userId));

        $record = $this->service->getTwoFactorForUser($userId);
        $this->assertNotNull($record);
        $this->assertSame($userId, $record['user_id']);
        $this->assertSame($secret, $record['secret']);
        $this->assertCount(8, $record['recovery_codes']);

        $firstCode = $recoveryCodes[0];
        $this->assertTrue($this->service->verifyAndConsumeRecoveryCode($userId, $firstCode));
        $this->assertFalse($this->service->verifyAndConsumeRecoveryCode($userId, $firstCode));

        $recordAfter = $this->service->getTwoFactorForUser($userId);
        $this->assertCount(7, $recordAfter['recovery_codes']);

        $this->service->disableTwoFactor($userId);
        $this->assertFalse($this->service->isEnabled($userId));
    }

    public function testTwoFactorAuthControllerFlow(): void
    {
        $_SESSION['user_id'] = 101;

        $setupResp = $this->controller->showSetup(new Psr7Request('GET', route_path('2fa.setup')));
        $this->assertSame(200, $setupResp->getStatusCode());
        $this->assertNotEmpty($_SESSION['2fa_pending_secret'] ?? '');
        $this->assertNotEmpty($_SESSION['2fa_pending_codes'] ?? '');

        $invalidVerifyReq = (new Psr7Request('POST', route_path('2fa.verify')))->withParsedBody(['code' => '000000']);
        $invalidVerifyResp = $this->controller->verifyAndEnable($invalidVerifyReq);
        $this->assertSame(302, $invalidVerifyResp->getStatusCode());

        $disableReq = new Psr7Request('POST', route_path('2fa.disable'));
        $disableResp = $this->controller->disable($disableReq);
        $this->assertSame(302, $disableResp->getStatusCode());
    }
}
