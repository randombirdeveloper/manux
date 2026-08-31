<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Entities\User;
use App\Domain\Enums\UserStatus;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class UserStatusEnumTest extends TestCase
{
    public function testUserStatusValuesAndLabels(): void
    {
        self::assertSame(0, UserStatus::PENDING->value);
        self::assertSame(1, UserStatus::ACTIVE->value);
        self::assertSame(2, UserStatus::SUSPENDED->value);
        self::assertSame(3, UserStatus::BANNED->value);

        self::assertFalse(UserStatus::PENDING->canLogin());
        self::assertTrue(UserStatus::ACTIVE->canLogin());
        self::assertFalse(UserStatus::SUSPENDED->canLogin());
        self::assertFalse(UserStatus::BANNED->canLogin());
    }

    public function testUserStatusFromValueParsing(): void
    {
        self::assertSame(UserStatus::PENDING, UserStatus::fromValue(0));
        self::assertSame(UserStatus::ACTIVE, UserStatus::fromValue(1));
        self::assertSame(UserStatus::SUSPENDED, UserStatus::fromValue(2));
        self::assertSame(UserStatus::BANNED, UserStatus::fromValue(3));
    }

    public function testUserStatusRejectsInvalidValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UserStatus::fromValue(99);
    }

    public function testUserEntityStatusMethods(): void
    {
        $user = new User();
        self::assertTrue($user->isActive());
        self::assertSame(UserStatus::ACTIVE, $user->getStatus());

        $user->setStatus(UserStatus::SUSPENDED);
        self::assertTrue($user->isSuspended());
        self::assertFalse($user->isActive());
        self::assertSame(2, $user->status);

        $user->setStatus(UserStatus::BANNED);
        self::assertTrue($user->isBanned());
        self::assertSame(3, $user->status);
    }
}
