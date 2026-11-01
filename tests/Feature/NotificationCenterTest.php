<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Messaging\Application\Service\NotificationCommandService;
use App\Modules\Messaging\Application\Service\NotificationQueryService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Web\NotificationCenterController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class NotificationCenterTest extends TestCase
{
    private Connection $connection;
    private NotificationCenterController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $em = new EntityManager($this->connection);

        for ($i = 1; $i <= 5; $i++) {
            $isRead = ($i <= 2) ? 1 : 0;
            $em->tableUpsert('notifications', [
                'id' => $i,
                'user_id' => 1,
                'type' => 'reply',
                'data' => '{"thread_id":1}',
                'is_read' => $isRead,
                'group_key' => 'group_1',
                'created_at' => '2026-09-01 10:00:00',
            ], ['id']);
        }
        $queryPort = new \App\Modules\Messaging\Infrastructure\Persistence\DatabaseNotificationQueryPort($this->connection);
        $commandPort = new \App\Modules\Messaging\Infrastructure\Persistence\DatabaseNotificationCommandPort($this->connection);
        $queryService = new NotificationQueryService($queryPort);
        $commandService = new NotificationCommandService($commandPort);

        $view = new class () extends TemplateEngine {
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
        $request = new Psr7Request('GET', route_path('notifications.index'));
        $response = $this->controller->index($request);

        self::assertSame(403, $response->getStatusCode());
    }

    public function testIndexReturns200WithNotificationsWhenAuthenticated(): void
    {
        $_SESSION['user_id'] = 1;
        $request = new Psr7Request('GET', route_path('notifications.index'), [], '', '1.1', ['filter' => 'all', 'page' => '1']);
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Notification Center HTML', (string)$response->getBody());
    }

    public function testMarkAllReadMarksAllUnreadNotifications(): void
    {
        $_SESSION['user_id'] = 1;
        $request = new Psr7Request('POST', route_path('notifications.mark_all_read'));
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
        $request = new Psr7Request('POST', route_path('notifications.mark_read', ['id' => 4]));
        $response = $this->controller->markRead($request, ['id' => 4]);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertIsArray($body);
        self::assertTrue($body['success']);
    }
}
