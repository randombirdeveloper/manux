<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Components\Forum\ActiveMembersComponent;
use PHPUnit\Framework\TestCase;

class ActiveMembersComponentTest extends TestCase
{
    public function testActiveMembersComponentMetadataAndDefaults(): void
    {
        $comp = new ActiveMembersComponent();
        self::assertSame('active-members', $comp->getName());
        self::assertSame('forum', $comp->getCategory());
        self::assertSame('users', $comp->getIcon());

        $defaults = $comp->getDefaultProps();
        self::assertArrayHasKey('title', $defaults);
        self::assertArrayHasKey('limit', $defaults);
        self::assertArrayHasKey('badge', $defaults);
    }

    public function testActiveMembersComponentRendersWithCustomBadge(): void
    {
        $comp = new ActiveMembersComponent();
        $html = $comp->render([
            'title' => 'Topluluk Üyeleri',
            'badge' => '24 üye',
        ], ['widget_id' => 'test-am']);

        self::assertStringContainsString('Topluluk Üyeleri', $html);
        self::assertStringContainsString("<span class='badge badge--secondary'>24 üye</span>", $html);
        self::assertStringContainsString("panel__collapse-btn", $html);
    }

    public function testActiveMembersComponentRendersPanelActions(): void
    {
        $comp = new ActiveMembersComponent();
        $html = $comp->render([], ['widget_id' => 'test-am-default']);

        self::assertStringContainsString('panel__actions', $html);
        self::assertStringContainsString('data-widget-id=\'active-members\'', $html);
    }

    public function testActiveMembersComponentRendersMembersAndAvatars(): void
    {
        $mockUser1 = new \stdClass();
        $mockUser1->id = 1;
        $mockUser1->username = 'alice';
        $mockUser1->avatar = 'https://example.com/alice.jpg';

        $mockUser2 = new \stdClass();
        $mockUser2->id = 2;
        $mockUser2->username = 'bob';
        $mockUser2->avatar = '';

        $mockRepo = $this->createMock(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class);
        $mockRepo->method('findBy')->willReturn([$mockUser1, $mockUser2]);
        $mockRepo->method('count')->willReturn(2);

        \App\Core\Container::getInstance()->bind(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class, fn () => $mockRepo);

        $comp = new ActiveMembersComponent();
        $html = $comp->render([], ['widget_id' => 'am_test']);

        self::assertStringContainsString('alice', $html);
        self::assertStringContainsString('bob', $html);
        self::assertStringContainsString('https://example.com/alice.jpg', $html);
        self::assertStringContainsString('community-member__avatar--fallback', $html);
        self::assertStringContainsString('BO', $html);
    }

    public function testActiveMembersComponentRendersShowAllToggleWhenMoreThanSixMembers(): void
    {
        $users = [];
        for ($i = 1; $i <= 7; $i++) {
            $u = new \stdClass();
            $u->id = $i;
            $u->username = 'user' . $i;
            $u->avatar = '';
            $users[] = $u;
        }

        $mockRepo = $this->createMock(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class);
        $mockRepo->method('findBy')->willReturn($users);
        $mockRepo->method('count')->willReturn(7);

        \App\Core\Container::getInstance()->bind(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class, fn () => $mockRepo);

        $comp = new ActiveMembersComponent();
        $html = $comp->render([], ['widget_id' => 'am_toggle_test']);

        self::assertStringContainsString('data-members-toggle', $html);
        self::assertStringContainsString('community-widget__expand-btn', $html);
        self::assertStringContainsString('aria-expanded=\'false\'', $html);
    }
}
