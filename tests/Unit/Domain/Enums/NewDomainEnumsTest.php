<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Enums;

use App\Domain\Entities\Role;
use App\Domain\Enums\ReportTargetType;
use App\Domain\Enums\StatusCardVariant;
use App\Domain\Enums\UserRole;
use App\I18n\DateTimeFormatRole;
use App\I18n\DateTimeFormatterInterface;
use App\Plugins\BlogPlugin\Domain\Enums\BlogSort;
use PHPUnit\Framework\TestCase;

class NewDomainEnumsTest extends TestCase
{
    public function testUserRoleEnumCasesAndMethods(): void
    {
        $this->assertSame(1, UserRole::SUPER_ADMIN->value);
        $this->assertSame(2, UserRole::ADMIN->value);
        $this->assertSame(3, UserRole::MODERATOR->value);
        $this->assertSame(4, UserRole::VIP->value);
        $this->assertSame(5, UserRole::MEMBER->value);
        $this->assertSame(6, UserRole::BANNED->value);
        $this->assertSame(7, UserRole::GUEST->value);

        $this->assertTrue(UserRole::SUPER_ADMIN->isStaff());
        $this->assertTrue(UserRole::ADMIN->isStaff());
        $this->assertTrue(UserRole::MODERATOR->isStaff());
        $this->assertFalse(UserRole::MEMBER->isStaff());
        $this->assertFalse(UserRole::VIP->isStaff());

        $this->assertSame('roles.admin', UserRole::ADMIN->label());
        $this->assertSame(UserRole::MEMBER, UserRole::fromOrDefault(null));
        $this->assertSame(UserRole::SUPER_ADMIN, UserRole::fromOrDefault('1'));
        $this->assertSame(UserRole::MEMBER, UserRole::fromOrDefault('invalid'));

        $this->assertSame(UserRole::SUPER_ADMIN->value, Role::ROLE_SUPER_ADMIN);
        $this->assertSame(UserRole::ADMIN->value, Role::ROLE_ADMIN);
        $this->assertSame(UserRole::MODERATOR->value, Role::ROLE_MODERATOR);
        $this->assertSame(UserRole::MEMBER->value, Role::ROLE_MEMBER);
    }

    public function testStatusCardVariantEnumCasesAndMethods(): void
    {
        $this->assertSame(['info', 'success', 'warning', 'danger', 'neutral', 'purple'], StatusCardVariant::values());
        $this->assertSame('fa-solid fa-circle-info', StatusCardVariant::INFO->icon());
        $this->assertSame('fa-solid fa-circle-check', StatusCardVariant::SUCCESS->icon());
        $this->assertSame('fa-solid fa-triangle-exclamation', StatusCardVariant::WARNING->icon());
        $this->assertSame('fa-solid fa-circle-xmark', StatusCardVariant::DANGER->icon());
        $this->assertSame('fa-solid fa-newspaper', StatusCardVariant::NEUTRAL->icon());
        $this->assertSame('fa-solid fa-bell', StatusCardVariant::PURPLE->icon());

        $this->assertSame(StatusCardVariant::INFO, StatusCardVariant::fromOrDefault(null));
        $this->assertSame(StatusCardVariant::WARNING, StatusCardVariant::fromOrDefault('warning'));
        $this->assertSame(StatusCardVariant::INFO, StatusCardVariant::fromOrDefault('non_existent'));
    }

    public function testDateTimeFormatRoleEnumCasesAndMethods(): void
    {
        $this->assertSame(['date', 'date_time', 'time', 'relative', 'machine'], DateTimeFormatRole::values());
        $this->assertSame(DateTimeFormatRole::DATE_TIME, DateTimeFormatRole::fromOrDefault(null));
        $this->assertSame(DateTimeFormatRole::DATE, DateTimeFormatRole::fromOrDefault('date'));

        $this->assertSame(DateTimeFormatRole::DATE->value, DateTimeFormatterInterface::ROLE_DATE);
        $this->assertSame(DateTimeFormatRole::DATE_TIME->value, DateTimeFormatterInterface::ROLE_DATE_TIME);
        $this->assertSame(DateTimeFormatRole::TIME->value, DateTimeFormatterInterface::ROLE_TIME);
        $this->assertSame(DateTimeFormatRole::RELATIVE->value, DateTimeFormatterInterface::ROLE_RELATIVE);
        $this->assertSame(DateTimeFormatRole::MACHINE->value, DateTimeFormatterInterface::ROLE_MACHINE);
    }

    public function testReportTargetTypeEnumCasesAndMethods(): void
    {
        $this->assertSame(['post', 'thread', 'user'], ReportTargetType::values());
        $this->assertSame(ReportTargetType::POST, ReportTargetType::fromOrDefault(null));
        $this->assertSame(ReportTargetType::THREAD, ReportTargetType::fromOrDefault('thread'));
        $this->assertSame(ReportTargetType::USER, ReportTargetType::fromOrDefault('user'));
    }

    public function testBlogSortEnumCasesAndMethods(): void
    {
        $this->assertSame(['newest', 'oldest', 'popular', 'title_asc'], BlogSort::values());
        $this->assertSame(BlogSort::NEWEST, BlogSort::fromOrDefault(null));
        $this->assertSame(BlogSort::POPULAR, BlogSort::fromOrDefault('popular'));
        $this->assertSame(BlogSort::NEWEST, BlogSort::fromOrDefault('invalid_sort'));
    }
}
