<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Auth\UserSessionService;
use App\Database\Connection;
use App\Http\Controllers\Web\UserSessionController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\View\TemplateEngine;
use PDO;
use PHPUnit\Framework\TestCase;

final class UserSessionManagementTest extends TestCase
{
    private Connection $connection;
    private UserSessionService $sessionService;
    private UserSessionController $controller;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE user_security_sessions (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, session_hash TEXT, ip_address TEXT, user_agent TEXT, device_name TEXT NULL, location_city TEXT NULL, last_seen_at TEXT, revoked_at TEXT NULL, created_at TEXT)');

        $pdo->exec("INSERT INTO user_security_sessions (id, user_id, session_hash, ip_address, user_agent, last_seen_at, revoked_at, created_at) VALUES (1, 10, 'current_hash', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0)', '2026-09-01 12:00:00', NULL, '2026-09-01 12:00:00')");
        $pdo->exec("INSERT INTO user_security_sessions (id, user_id, session_hash, ip_address, user_agent, last_seen_at, revoked_at, created_at) VALUES (2, 10, 'mobile_hash', '192.168.1.5', 'Mozilla/5.0 (iPhone; CPU iPhone OS 16)', '2026-09-01 11:00:00', NULL, '2026-09-01 11:00:00')");
        $pdo->exec("INSERT INTO user_security_sessions (id, user_id, session_hash, ip_address, user_agent, last_seen_at, revoked_at, created_at) VALUES (3, 10, 'other_hash', '10.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X)', '2026-09-01 10:00:00', NULL, '2026-09-01 10:00:00')");

        $this->connection = new Connection($pdo);
        $this->sessionService = new UserSessionService(new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseUserSessionRepository($this->connection));

        $view = new class extends TemplateEngine {
            public function __construct()
            {
            }
            public function render(string $view, array $data = [], ?string $layout = null): string
            {
                return '<div>Sessions View HTML</div>';
            }
        };

        $translator = new Translator('en');
        $this->controller = new UserSessionController($this->sessionService, $view, $translator);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
        $_SESSION['user_id'] = 10;
    }

    public function testIndexListsActiveSessions(): void
    {
        $request = new Psr7Request('GET', '/user/sessions');
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Sessions View HTML', (string)$response->getBody());
    }

    public function testRevokeSpecificSession(): void
    {
        $request = new Psr7Request('POST', '/user/sessions/destroy/2');
        $response = $this->controller->destroy($request, ['id' => 2]);

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($this->sessionService->isSessionRevoked('mobile_hash'));
        self::assertFalse($this->sessionService->isSessionRevoked('current_hash'));
    }

    public function testRevokeAllOthersPreservesCurrentSession(): void
    {
        $sessionsBefore = $this->sessionService->getActiveSessions(10, 'current_hash');
        self::assertCount(3, $sessionsBefore);

        $revokedCount = $this->sessionService->revokeOtherSessions(10, 'current_hash');
        self::assertSame(2, $revokedCount);

        $sessionsAfter = $this->sessionService->getActiveSessions(10, 'current_hash');
        self::assertCount(1, $sessionsAfter);
        self::assertTrue($sessionsAfter[0]['is_current']);
    }
}
