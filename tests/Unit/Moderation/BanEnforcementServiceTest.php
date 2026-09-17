<?php

declare(strict_types=1);

namespace Tests\Unit\Moderation;

use App\Application\Moderation\BanEnforcementService;
use App\Application\Moderation\ModerationPermissionService;
use App\Domain\Entities\UserBan;
use App\Domain\Repositories\UserBanRepositoryInterface;
use App\Security\AuditLoggerInterface;
use PHPUnit\Framework\TestCase;

final class BanEnforcementServiceTest extends TestCase
{
    private UserBanRepositoryInterface $banRepo;
    private ModerationPermissionService $permissions;
    private AuditLoggerInterface $auditLogger;
    private BanEnforcementService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->banRepo = $this->createMock(UserBanRepositoryInterface::class);
        $this->permissions = $this->createMock(ModerationPermissionService::class);
        $this->auditLogger = $this->createMock(AuditLoggerInterface::class);

        $this->service = new BanEnforcementService(
            $this->banRepo,
            $this->permissions,
            $this->auditLogger
        );
    }

    public function testIsSiteBannedReturnsFalseForGuestOrNonBanned(): void
    {
        self::assertFalse($this->service->isSiteBanned(0));
        self::assertFalse($this->service->isSiteBanned(-1));

        $this->banRepo->method('findActiveSiteBan')->with(5)->willReturn(null);
        self::assertFalse($this->service->isSiteBanned(5));
    }

    public function testIsSiteBannedReturnsTrueForActiveBan(): void
    {
        $ban = new UserBan([
            'id' => 1,
            'user_id' => 5,
            'scope' => UserBan::SCOPE_SITE,
            'expires_at' => null,
            'revoked_at' => null,
        ]);

        $this->banRepo->method('findActiveSiteBan')->with(5)->willReturn($ban);

        self::assertTrue($this->service->isSiteBanned(5));
        self::assertSame($ban, $this->service->getActiveSiteBan(5));
    }

    public function testIsCategoryBannedInheritsSiteBan(): void
    {
        $ban = new UserBan([
            'id' => 1,
            'user_id' => 5,
            'scope' => UserBan::SCOPE_SITE,
            'expires_at' => null,
            'revoked_at' => null,
        ]);

        $this->banRepo->method('findActiveSiteBan')->with(5)->willReturn($ban);

        self::assertTrue($this->service->isCategoryBanned(5, 10));
    }

    public function testIsCategoryBannedForSpecificCategory(): void
    {
        $this->banRepo->method('findActiveSiteBan')->with(5)->willReturn(null);

        $catBan = new UserBan([
            'id' => 2,
            'user_id' => 5,
            'scope' => UserBan::SCOPE_CATEGORY,
            'category_id' => 10,
            'expires_at' => null,
            'revoked_at' => null,
        ]);

        $this->banRepo->method('findActiveCategoryBan')->willReturnCallback(function (int $uid, int $cid) use ($catBan) {
            if ($uid === 5 && $cid === 10) {
                return $catBan;
            }
            return null;
        });

        self::assertTrue($this->service->isCategoryBanned(5, 10));
        self::assertFalse($this->service->isCategoryBanned(5, 20));
        self::assertSame($catBan, $this->service->getActiveCategoryBan(5, 10));
    }

    public function testBanUserThrowsExceptionWhenUnauthorized(): void
    {
        $this->permissions->method('canBanUser')->willReturn(false);

        $this->expectException(\DomainException::class);

        $this->service->banUser(5, 10, 'site', 'Spamming');
    }

    public function testBanUserCreatesSiteBanAndLogsAudit(): void
    {
        $this->permissions->method('canBanUser')
            ->with(1, 10, 'site', null)
            ->willReturn(true);

        $this->banRepo->expects($this->once())
            ->method('save')
            ->with($this->callback(function (UserBan $b) {
                return $b->user_id === 10
                    && $b->banned_by === 1
                    && $b->scope === UserBan::SCOPE_SITE
                    && $b->category_id === null
                    && $b->reason === 'Harassment';
            }));

        $this->auditLogger->expects($this->once())
            ->method('log')
            ->with('user.banned', 1, $this->callback(function (array $context) {
                return $context['target_user_id'] === 10
                    && $context['scope'] === 'site'
                    && $context['reason'] === 'Harassment';
            }));

        $ban = $this->service->banUser(1, 10, 'site', 'Harassment');

        self::assertSame(10, $ban->user_id);
        self::assertSame('site', $ban->scope);
    }

    public function testBanUserCreatesCategoryBanAndLogsAudit(): void
    {
        $this->permissions->method('canBanUser')
            ->with(2, 10, 'category', 42)
            ->willReturn(true);

        $this->banRepo->expects($this->once())->method('save');
        $this->auditLogger->expects($this->once())->method('log');

        $ban = $this->service->banUser(2, 10, 'category', 'Category rules violation', null, 42);

        self::assertSame('category', $ban->scope);
        self::assertSame(42, $ban->category_id);
    }

    public function testRevokeBanSavesRevocationAndLogsAudit(): void
    {
        $activeBan = new UserBan([
            'id' => 99,
            'user_id' => 10,
            'scope' => UserBan::SCOPE_SITE,
            'expires_at' => null,
            'revoked_at' => null,
        ]);

        $this->banRepo->method('find')->with(99)->willReturn($activeBan);

        $this->banRepo->expects($this->once())
            ->method('save')
            ->with($this->callback(function (UserBan $b) {
                return $b->revoked_by === 1 && $b->revocation_reason === 'Appeal approved';
            }));

        $this->auditLogger->expects($this->once())
            ->method('log')
            ->with('user.ban_revoked', 1, $this->callback(function (array $ctx) {
                return $ctx['ban_id'] === 99 && $ctx['target_user_id'] === 10;
            }));

        $result = $this->service->revokeBan(99, 1, 'Appeal approved');

        self::assertTrue($result);
        self::assertFalse($activeBan->isActive());
    }

    public function testRevokeBanReturnsFalseWhenBanNotFoundOrInactive(): void
    {
        $expiredBan = new UserBan([
            'id' => 124,
            'user_id' => 10,
            'expires_at' => date('Y-m-d H:i:s', time() - 3600),
            'revoked_at' => null,
        ]);

        $this->banRepo->method('find')->willReturnCallback(function (int $id) use ($expiredBan) {
            if ($id === 124) {
                return $expiredBan;
            }
            return null;
        });

        self::assertFalse($this->service->revokeBan(123, 1));
        self::assertFalse($this->service->revokeBan(124, 1));
    }

    public function testUserBanEntityIsActiveBehavior(): void
    {
        $indefiniteBan = new UserBan(['expires_at' => null, 'revoked_at' => null]);
        self::assertTrue($indefiniteBan->isActive());

        $futureBan = new UserBan([
            'expires_at' => date('Y-m-d H:i:s', time() + 86400),
            'revoked_at' => null,
        ]);
        self::assertTrue($futureBan->isActive());

        $expiredBan = new UserBan([
            'expires_at' => date('Y-m-d H:i:s', time() - 60),
            'revoked_at' => null,
        ]);
        self::assertFalse($expiredBan->isActive());

        $revokedBan = new UserBan([
            'expires_at' => date('Y-m-d H:i:s', time() + 86400),
            'revoked_at' => date('Y-m-d H:i:s'),
        ]);
        self::assertFalse($revokedBan->isActive());
    }
}
