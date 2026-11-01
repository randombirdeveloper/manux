<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Contracts\EntityStoreInterface;
use App\Cqrs\Queries\GetAvailableBadgesHandler;
use App\Cqrs\Queries\GetAvailableBadgesQuery;
use App\Cqrs\Queries\GetCategoryListHandler;
use App\Cqrs\Queries\GetCategoryListQuery;
use App\Cqrs\Queries\GetConversationMessagesHandler;
use App\Cqrs\Queries\GetConversationMessagesQuery;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;
use App\Cqrs\Queries\GetPopularTagsHandler;
use App\Cqrs\Queries\GetPopularTagsQuery;
use App\Cqrs\Queries\GetUserConversationsHandler;
use App\Cqrs\Queries\GetUserConversationsQuery;
use App\Cqrs\Queries\GetUserNotificationsHandler;
use App\Cqrs\Queries\GetUserNotificationsQuery;
use App\Domain\Entities\Badge;
use App\Domain\Entities\Category;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Domain\Entities\NotificationEntity;
use App\Domain\Entities\Tag;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;
use PHPUnit\Framework\TestCase;

class CqrsQueriesTest extends TestCase
{
    public function testGetCategoryListQuery(): void
    {
        $catRepo = $this->createMock(CategoryRepositoryInterface::class);
        $c1 = new Category();
        $c1->id = 1;
        $c1->name = 'Tech';
        $catRepo->expects($this->once())->method('findBy')->willReturn([$c1]);

        $handler = new GetCategoryListHandler($catRepo);
        $results = $handler->handle(new GetCategoryListQuery());

        $this->assertCount(1, $results);
        $this->assertSame('Tech', $results[0]->name);
    }

    public function testGetUserConversationsQuery(): void
    {
        $convRepo = $this->createMock(ConversationRepositoryInterface::class);
        $conv = new Conversation();
        $conv->id = 1;
        $conv->title = 'Private Chat';
        $convRepo->expects($this->once())->method('findByUser')->with(5, 20, 0)->willReturn([$conv]);

        $handler = new GetUserConversationsHandler($convRepo);
        $results = $handler->handle(new GetUserConversationsQuery(5));

        $this->assertCount(1, $results);
        $this->assertSame('Private Chat', $results[0]->title);
    }

    public function testGetConversationMessagesQuery(): void
    {
        $msgRepo = $this->createMock(ConversationMessageRepositoryInterface::class);
        $msg = new ConversationMessage();
        $msg->id = 1;
        $msg->message = 'Hello world';
        $msgRepo->expects($this->once())->method('findByConversation')->with(10, 50, 0)->willReturn([$msg]);

        $handler = new GetConversationMessagesHandler($msgRepo);
        $results = $handler->handle(new GetConversationMessagesQuery(10));

        $this->assertCount(1, $results);
        $this->assertSame('Hello world', $results[0]->message);
    }

    public function testGetUserNotificationsQuery(): void
    {
        $notifRepo = $this->createMock(NotificationRepositoryInterface::class);
        $notif = new NotificationEntity();
        $notif->id = 1;
        $notifRepo->expects($this->once())->method('findUnreadByUser')->with(7, 50)->willReturn([$notif]);

        $handler = new GetUserNotificationsHandler($notifRepo);
        $results = $handler->handle(new GetUserNotificationsQuery(7));

        $this->assertCount(1, $results);
    }

    public function testGetPopularTagsQuery(): void
    {
        $tagRepo = $this->createMock(TagRepositoryInterface::class);
        $tag = new Tag();
        $tag->name = 'PHP';
        $tagRepo->expects($this->once())->method('findPopular')->with(10)->willReturn([$tag]);

        $handler = new GetPopularTagsHandler($tagRepo);
        $results = $handler->handle(new GetPopularTagsQuery(10));

        $this->assertCount(1, $results);
        $this->assertSame('PHP', $results[0]->name);
    }

    public function testGetAvailableBadgesQuery(): void
    {
        $badgeRepo = $this->createMock(BadgeRepositoryInterface::class);
        $badge = new Badge();
        $badge->name = 'Expert';
        $badgeRepo->expects($this->once())->method('findByMinReputation')->with(500)->willReturn([$badge]);

        $handler = new GetAvailableBadgesHandler($badgeRepo);
        $results = $handler->handle(new GetAvailableBadgesQuery(500));

        $this->assertCount(1, $results);
        $this->assertSame('Expert', $results[0]->name);
    }
}
