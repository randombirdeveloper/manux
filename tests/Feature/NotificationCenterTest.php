<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Notifications\NotificationCommandService;
use App\Application\Notifications\NotificationQueryService;
use App\Database\Connection;
use App\Http\Controllers\Web\NotificationCenterController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\View\TemplateEngine;
use PDO;
use PHPUnit\Framework\TestCase;

final class NotificationCenterTest extends TestCase
{
    private Connection $connection;
    private NotificationCenterController $controller;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec('CREATE TABLE notifications (id INTEGER PRIMARY KEY, user_id INTEGER, type TEXT, data TEXT, is_read INTEGER DEFAULT 0, group_key TEXT NULL, created_at TEXT)');
        for ($i = 1; $i <= 5; $i++) {
            $isRead = ($i <= 2) ? 1 : 0;
            $pdo->exec("INSERT INTO notifications (id, user_id, type, data, is_read, group_key, created_at) VALUES ({$i}, 1, 'reply', '{\"thread_id\":1}', {$isRead}, 'group_1', '2026-09-01 10:00:00')");
        }

        $this->connection = new Connection($pdo);
        $queryPort = new \App\Modules\Messaging\Infrastructure\Persistence\DatabaseNotificationQueryPort($this->connection);
        $commandPort = new \App\Modules\Messaging\Infrastructure\Persistence\DatabaseNotificationCommandPort($this->connection);
        $queryService = new NotificationQueryService($queryPort);
        $commandService = new NotificationCommandService($commandPort);

        $view = new class extends TemplateEngine {
            public function __construct()
            {
            }
            public function render(string $view, array $data = [], ?string $layout = null): string
            {
                return '<div>Notification Center HTML</div>';
            }
        };

        $translator = new Translator('en');
        $this->controller = new NotificationCenterController($queryService, $commandService, $view, $translator);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
    }

    public function testIndexReturns403WhenUnauthenticated(): void
    {
        $_SESSION['user_id'] = 0;
        $request = new Psr7Request('GET', '/notifications');
        $response = $this->controller->index($request);

        self::assertSame(403, $response->getStatusCode());
    }

    public function testIndexReturns200WithNotificationsWhenAuthenticated(): void
    {
        $_SESSION['user_id'] = 1;
        $request = new Psr7Request('GET', '/notifications', [], '', '1.1', ['filter' => 'all', 'page' => '1']);
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Notification Center HTML', (string)$response->getBody());
    }

    public function testMarkAllReadMarksAllUnreadNotifications(): void
    {
        $_SESSION['user_id'] = 1;
        $request = new Psr7Request('POST', '/notifications/mark-all-read');
        $response = $this->controller->markAllRead($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertIsArray($body);
        self::assertTrue($body['success']);
        self::assertSame(3, $body['affected']);
    }

    public function testMarkReadSingleNotification(): void
    {
        $_SESSION['user_id'] = 1;
        $request = new Psr7Request('POST', '/notifications/mark-read/4');
        $response = $this->controller->markRead($request, ['id' => 4]);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertIsArray($body);
        self::assertTrue($body['success']);
    }
}
