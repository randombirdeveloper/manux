<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Modules\Messaging\Application\Service\NotificationGroupingService;
use PHPUnit\Framework\TestCase;

final class NotificationGroupingServiceTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private NotificationGroupingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);
        $this->service = new NotificationGroupingService($this->em);
    }

    public function testSecurityNotificationsBypassGroupingAndQuietHours(): void
    {
        $result = $this->service->processNotification(
            1,
            'security.password_reset',
            0,
            'System',
            'default',
            true
        );

        self::assertFalse($result['is_grouped']);
        self::assertFalse($result['defer_delivery']);
    }

    public function testSocialNotificationGrouping(): void
    {
        $result = $this->service->processNotification(
            5,
            'topic.reply',
            100,
            'Alice',
            'default',
            false
        );

        self::assertTrue($result['is_grouped']);
        self::assertSame('default:5:100:topic.reply', $result['aggregate_key']);
        self::assertSame('Alice', $result['latest_actor']);
    }
}
