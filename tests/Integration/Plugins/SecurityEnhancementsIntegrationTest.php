<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins;

use App\Database\Connection;
use App\Http\Psr7Request;
use App\Plugins\SecurityEnhancementsPlugin\Controllers\SecuritySessionController;
use App\Plugins\SecurityEnhancementsPlugin\Services\LoginSecurityService;
use PDO;
use PHPUnit\Framework\TestCase;

final class SecurityEnhancementsIntegrationTest extends TestCase
{
    private PDO $pdo;
    private Connection $connection;
    private LoginSecurityService $service;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE security_login_attempts (
            id INTEGER PRIMARY KEY,
            email_hash TEXT,
            ip_address TEXT,
            user_id INTEGER,
            country TEXT,
            city TEXT,
            was_successful INTEGER,
            created_at TEXT
        )');

        $this->pdo->exec('CREATE TABLE user_security_sessions (
            id INTEGER PRIMARY KEY,
            user_id INTEGER,
            session_hash TEXT UNIQUE,
            ip_address TEXT,
            user_agent TEXT,
            country TEXT,
            city TEXT,
            last_seen_at TEXT,
            revoked_at TEXT,
            created_at TEXT,
            device_name TEXT,
            location_city TEXT
        )');

        $this->pdo->exec('CREATE TABLE security_anomalies (
            id INTEGER PRIMARY KEY,
            user_id INTEGER,
            anomaly_type TEXT,
            ip_address TEXT,
            country TEXT,
            created_at TEXT
        )');

        $this->pdo->exec('CREATE TABLE audit_logs (
            id INTEGER PRIMARY KEY,
            user_id INTEGER,
            action TEXT,
            entity_type TEXT,
            entity_id TEXT,
            changes_json TEXT,
            ip_address TEXT,
            created_at TEXT
        )');

        $this->connection = $this->createMock(Connection::class);
        $this->connection->method('getPdo')->willReturn($this->pdo);

        $em = new \App\Database\EntityManager($this->connection);
        $repo = new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseLoginSecurityRepository($em);
        $this->service = new LoginSecurityService($repo, 3);
    }

    public function testInspectCleanStateReturnsNoDelayAndNoCaptcha(): void
    {
        $result = $this->service->inspect('user@example.com', '192.168.1.100');

        self::assertSame(0, $result['failures']);
        self::assertSame(0, $result['retry_after']);
        self::assertFalse($result['captcha_required']);
    }

    public function testInspectCapturesFailedAttemptsAndRequiresCaptchaAfterThreshold(): void
    {
        $email = 'target@example.com';
        $ip = '10.0.0.5';

        $this->service->recordAttempt($email, $ip, 'Mozilla/5.0', false);
        $this->service->recordAttempt($email, $ip, 'Mozilla/5.0', false);

        $inspection = $this->service->inspect($email, $ip);
        self::assertSame(2, $inspection['failures']);
        self::assertFalse($inspection['captcha_required']);

        $this->service->recordAttempt($email, $ip, 'Mozilla/5.0', false);

        $inspectionAfter3 = $this->service->inspect($email, $ip);
        self::assertSame(3, $inspectionAfter3['failures']);
        self::assertTrue($inspectionAfter3['captcha_required']);
    }

    public function testSuccessfulAttemptRecordsSessionAndAnomalies(): void
    {
        $email = 'john@example.com';
        $ip = '198.51.100.1';
        $userAgent = 'BrowserApp/1.0';

        $this->service->recordAttempt($email, $ip, $userAgent, true, 42, 'US', 'New York');

        $sessions = $this->service->sessions(42);
        self::assertCount(1, $sessions);
        self::assertSame('198.51.100.1', $sessions[0]['ip_address']);
        self::assertSame('BrowserApp/1.0', $sessions[0]['user_agent']);
        self::assertNull($sessions[0]['revoked_at']);
    }

    public function testRevokeSessionMarksRevokedAt(): void
    {
        $email = 'alice@example.com';
        $ip = '198.51.100.2';
        $userAgent = 'Mozilla/5.0';

        $this->service->recordAttempt($email, $ip, $userAgent, true, 55, 'DE', 'Berlin');

        $sessions = $this->service->sessions(55);
        self::assertCount(1, $sessions);
        $hash = (string)$sessions[0]['session_hash'];

        $revoked = $this->service->revokeSession(55, $hash);
        self::assertTrue($revoked);

        $sessionsAfter = $this->service->sessions(55);
        self::assertNotNull($sessionsAfter[0]['revoked_at']);

        $revokedAgain = $this->service->revokeSession(55, $hash);
        self::assertFalse($revokedAgain);
    }

    public function testSecuritySessionControllerIndexAndRevoke(): void
    {
        $this->service->recordAttempt('bob@example.com', '1.2.3.4', 'Firefox', true, 10, 'FR', 'Paris');
        $sessions = $this->service->sessions(10);
        $hash = (string)$sessions[0]['session_hash'];

        $controller = new SecuritySessionController($this->service);

        $request = new Psr7Request('GET', '/api/v1/security/sessions');
        $request = $request->withAttribute('auth_user_id', 10);

        $response = $controller->index($request);
        self::assertSame(200, $response->getStatusCode());
        $payload = json_decode((string)$response->getBody(), true);
        self::assertCount(1, $payload['data']['sessions'] ?? $payload['sessions']);

        $revokeResponse = $controller->revoke($request, $hash);
        self::assertSame(200, $revokeResponse->getStatusCode());

        $invalidRevokeResponse = $controller->revoke($request, 'non_existent_hash');
        self::assertSame(404, $invalidRevokeResponse->getStatusCode());
    }
}
