<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Domain\Entities\User;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Domain\Repositories\ProfileVisitorRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Domain\Repositories\UserFollowRepositoryInterface;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\I18n\Translator;
use App\Services\UserProfileDataAssembler;
use PHPUnit\Framework\TestCase;

final class UserProfileDataAssemblerTest extends TestCase
{
    public function testFormatsBirthdayCorrectly(): void
    {
        $assembler = new UserProfileDataAssembler(
            $this->createMock(ThreadRepositoryInterface::class),
            $this->createMock(PostRepositoryInterface::class),
            $this->createMock(UserFollowRepositoryInterface::class),
            $this->createMock(UserFriendshipRepositoryInterface::class),
            $this->createMock(ProfileVisitorRepositoryInterface::class),
            $this->createMock(SettingsRepositoryInterface::class),
            new Translator()
        );

        $user = new User();
        $user->birthday = '1995-06-15';

        $formatted = $assembler->formatBirthday($user, true);
        self::assertStringContainsString('15.06.1995', $formatted);

        $hidden = $assembler->formatBirthday($user, false);
        self::assertSame('', $hidden);
    }

    public function testResolvesAggregates(): void
    {
        $follows = $this->createMock(UserFollowRepositoryInterface::class);
        $follows->method('getFollowerCount')->with(10)->willReturn(42);
        $follows->method('getFollowingCount')->with(10)->willReturn(15);

        $friendships = $this->createMock(UserFriendshipRepositoryInterface::class);
        $friendships->method('getFriendCount')->with(10)->willReturn(8);

        $visitors = $this->createMock(ProfileVisitorRepositoryInterface::class);
        $visitors->method('getVisitorCount')->with(10)->willReturn(120);

        $assembler = new UserProfileDataAssembler(
            $this->createMock(ThreadRepositoryInterface::class),
            $this->createMock(PostRepositoryInterface::class),
            $follows,
            $friendships,
            $visitors,
            $this->createMock(SettingsRepositoryInterface::class),
            new Translator()
        );

        $aggregates = $assembler->resolveAggregates(10);

        self::assertSame(42, $aggregates['followerCount']);
        self::assertSame(15, $aggregates['followingCount']);
        self::assertSame(8, $aggregates['friendCount']);
        self::assertSame(120, $aggregates['visitorCount']);
    }
}
