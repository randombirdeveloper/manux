<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins;

use App\Http\Psr7Request;
use App\Plugins\CookieConsentPlugin\Controllers\CookieConsentApiController;
use App\Plugins\CookieConsentPlugin\Infrastructure\Migrations\CreateCookieConsentTables;
use App\Plugins\CookieConsentPlugin\Infrastructure\Persistence\PdoCookieConsentRepository;
use App\Plugins\CookieConsentPlugin\Services\CookieConsentService;
use PDO;
use PHPUnit\Framework\TestCase;

final class CookieConsentIntegrationTest extends TestCase
{
    private PDO $pdo;
    private CreateCookieConsentTables $migration;
    private PdoCookieConsentRepository $repository;
    private CookieConsentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $this->migration = new CreateCookieConsentTables();
        $this->migration->up($this->pdo);
        $this->repository = new PdoCookieConsentRepository(null, $this->pdo);
        $this->service = new CookieConsentService($this->repository);
    }

    protected function tearDown(): void
    {
        $this->migration->down($this->pdo);
        parent::tearDown();
    }

    public function testMigrationCreatesSettingsAndLogsTables(): void
    {
        foreach (['cookie_consent_settings', 'cookie_consent_logs'] as $table) {
            $stmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='{$table}'");
            self::assertNotFalse($stmt->fetchColumn());
        }
    }

    public function testSettingsPersistenceAndUpdate(): void
    {
        $updated = $this->service->updateSettings([
            'banner_enabled' => '1',
            'banner_position' => 'bottom_left',
            'consent_mode' => 'advanced',
            'policy_version' => '2.1',
            'cookie_expiry_days' => '180',
            'data_controller_name' => 'Test Forum A.Ş.',
            'data_controller_email' => 'kvkk@testforum.com.tr',
        ], 'default');

        self::assertSame('bottom_left', $updated['banner_position']);
        self::assertSame('2.1', $updated['policy_version']);
        self::assertSame('180', $updated['cookie_expiry_days']);
        self::assertSame('Test Forum A.Ş.', $updated['data_controller_name']);

        $reloaded = $this->service->getSettings('default');
        self::assertSame('bottom_left', $reloaded['banner_position']);
        self::assertSame('2.1', $reloaded['policy_version']);
        self::assertSame('kvkk@testforum.com.tr', $reloaded['data_controller_email']);
    }

    public function testApiSaveLogsConsentAndSetsCookieHeader(): void
    {
        $controller = new CookieConsentApiController($this->service);

        $request = (new Psr7Request('POST', '/api/v1/cookie-consent/save'))
            ->withParsedBody([
                'mode' => 'accept_all',
            ]);

        $response = $controller->save($request);
        self::assertSame(200, $response->getStatusCode());

        $setCookie = $response->getHeaderLine('Set-Cookie');
        self::assertStringContainsString(CookieConsentService::COOKIE_NAME . '=', $setCookie);

        $payload = json_decode((string)$response->getBody(), true);
        self::assertTrue($payload['success']);
        self::assertTrue($payload['consent']['analytics']);
        self::assertTrue($payload['consent']['marketing']);

        $stats = $this->repository->getConsentStats('default');
        self::assertSame(1, $stats['total']);
        self::assertSame(1, $stats['accept_all']);

        $logs = $this->repository->findRecentLogs('default');
        self::assertCount(1, $logs);
        self::assertSame('accept_all', $logs[0]->decisionMode);

        $this->repository->purgeLogs('default');
        self::assertCount(0, $this->repository->findRecentLogs('default'));
    }
}
