<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Container;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use App\View\Components\HeaderViewComposer;
use PHPUnit\Framework\TestCase;

final class HeaderViewComposerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        HeaderViewComposer::clearCache();
    }

    protected function tearDown(): void
    {
        HeaderViewComposer::clearCache();
        parent::tearDown();
    }

    public function testGetUnreadNotificationsCountReturnsZeroForGuest(): void
    {
        $count = HeaderViewComposer::getUnreadNotificationsCount(0);
        $this->assertSame(0, $count);

        $countNegative = HeaderViewComposer::getUnreadNotificationsCount(-5);
        $this->assertSame(0, $countNegative);
    }

    public function testGetUnreadNotificationsCountQueriesRepositoryWhenBound(): void
    {
        $mockRepo = $this->createMock(NotificationRepositoryInterface::class);
        $mockRepo->expects($this->once())
            ->method('countUnreadByUser')
            ->with(42)
            ->willReturn(7);

        $origContainer = Container::getInstance();
        $testContainer = new Container();
        $testContainer->instance(NotificationRepositoryInterface::class, $mockRepo);
        Container::setInstance($testContainer);

        try {
            $count = HeaderViewComposer::getUnreadNotificationsCount(42);
            $this->assertSame(7, $count);

            $cachedCount = HeaderViewComposer::getUnreadNotificationsCount(42);
            $this->assertSame(7, $cachedCount);
        } finally {
            Container::setInstance($origContainer);
        }
    }

    public function testComposePopulatesUnreadNotificationsCount(): void
    {
        $data = ['currentUserId' => 0, 'siteTitle' => 'Test'];
        $composed = HeaderViewComposer::compose($data);

        $this->assertArrayHasKey('unreadNotificationsCount', $composed);
        $this->assertSame(0, $composed['unreadNotificationsCount']);

        $explicitData = ['currentUserId' => 12, 'unreadNotificationsCount' => 99];
        $composedExplicit = HeaderViewComposer::compose($explicitData);
        $this->assertSame(99, $composedExplicit['unreadNotificationsCount']);
    }

    public function testUnreadNotificationsCountHelper(): void
    {
        $this->assertTrue(function_exists('unread_notifications_count'));
        $count = unread_notifications_count(0);
        $this->assertSame(0, $count);
    }
}
