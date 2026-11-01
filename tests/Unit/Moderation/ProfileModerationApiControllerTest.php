<?php

declare(strict_types=1);

namespace Tests\Unit\Moderation;

use App\Application\Moderation\BanEnforcementService;
use App\Application\Moderation\ModerationPermissionService;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Entities\UserBan;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Domain\Repositories\UserBanRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Http\Controllers\Api\V1\ProfileModerationApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface;
use App\Plugins\WarningSystemPlugin\Entities\UserWarning;
use App\Plugins\WarningSystemPlugin\Services\WarningEngine;
use App\Security\AuditLoggerInterface;
use PHPUnit\Framework\TestCase;

final class ProfileModerationApiControllerTest extends TestCase
{
    private ModerationPermissionService $permissions;
    private BanEnforcementService $bans;
    private UserRepositoryInterface $users;
    private Translator $translator;
    private WarningEngine $warningEngine;
    private WarningRepositoryInterface $warningRepository;
    private WarningReasonRepositoryInterface $reasonRepository;
    private UserBanRepositoryInterface $banRepository;
    private RoleRepositoryInterface $roles;
    private AuditLoggerInterface $auditLogger;
    private ProfileModerationApiController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->permissions = $this->createMock(ModerationPermissionService::class);
        $this->users = $this->createMock(UserRepositoryInterface::class);
        $this->translator = $this->createMock(Translator::class);
        $this->warningRepository = $this->createMock(WarningRepositoryInterface::class);
        $this->reasonRepository = $this->createMock(WarningReasonRepositoryInterface::class);
        $this->banRepository = $this->createMock(UserBanRepositoryInterface::class);
        $this->roles = $this->createMock(RoleRepositoryInterface::class);
        $this->auditLogger = $this->createMock(AuditLoggerInterface::class);

        $this->bans = new BanEnforcementService(
            $this->banRepository,
            $this->permissions,
            $this->auditLogger
        );

        $this->warningEngine = new WarningEngine(
            $this->warningRepository,
            $this->reasonRepository,
            $this->users,
            $this->auditLogger
        );

        $this->translator->method('trans')->willReturnCallback(static fn (string $key): string => $key);

        $this->controller = new ProfileModerationApiController(
            $this->permissions,
            $this->bans,
            $this->users,
            $this->translator,
            $this->warningEngine,
            $this->warningRepository,
            $this->banRepository,
            $this->roles,
            $this->auditLogger
        );
    }

    public function testInfoDeniesAccessWhenCannotAccessPanel(): void
    {
        $this->permissions->method('canAccessPanel')->with(1)->willReturn(false);

        $request = (new Psr7Request('GET', '/api/v1/profile/2/moderation-info'))
            ->withAttribute('auth_user_id', 1);

        $response = $this->controller->info($request, 2);
        self::assertSame(403, $response->getStatusCode());
    }

    public function testInfoReturnsNotFoundWhenUserDoesNotExist(): void
    {
        $this->permissions->method('canAccessPanel')->with(1)->willReturn(true);
        $this->users->method('find')->with(999)->willReturn(null);

        $request = (new Psr7Request('GET', '/api/v1/profile/999/moderation-info'))
            ->withAttribute('auth_user_id', 1);

        $response = $this->controller->info($request, 999);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testInfoReturnsDataForValidUser(): void
    {
        $targetUser = new User();
        $targetUser->id = 2;
        $targetUser->username = 'tester';
        $targetUser->role = 'member';
        $targetUser->role_id = 3;

        $this->permissions->method('canAccessPanel')->with(1)->willReturn(true);
        $this->users->method('find')->with(2)->willReturn($targetUser);
        $this->banRepository->method('findActiveSiteBan')->with(2)->willReturn(null);
        $this->warningRepository->method('activePoints')->with(2)->willReturn(20);
        $this->warningRepository->method('findByUser')->with(2)->willReturn([]);
        $this->banRepository->method('findActiveBansByUser')->with(2)->willReturn([]);
        $this->permissions->method('canWarnUser')->with(1, 2)->willReturn(true);
        $this->permissions->method('canBanUser')->with(1, 2, 'site')->willReturn(true);
        $this->permissions->method('isSuperAdmin')->with(1)->willReturn(true);

        $request = (new Psr7Request('GET', '/api/v1/profile/2/moderation-info'))
            ->withAttribute('auth_user_id', 1);

        $response = $this->controller->info($request, 2);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(2, $body['data']['user_id']);
        self::assertSame('tester', $body['data']['username']);
        self::assertSame(20, $body['data']['warning_points']);
        self::assertTrue($body['data']['permissions']['can_warn']);
    }

    public function testWarnRequiresValidReason(): void
    {
        $this->permissions->method('canWarnUser')->with(1, 2)->willReturn(true);
        $this->permissions->method('isTargetProtected')->with(2)->willReturn(false);

        $request = (new Psr7Request('POST', '/api/v1/profile/2/warn'))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody([]);

        $response = $this->controller->warn($request, 2);
        self::assertSame(422, $response->getStatusCode());
    }

    public function testWarnIssuesWarningSuccessfully(): void
    {
        $this->permissions->method('canWarnUser')->with(1, 2)->willReturn(true);
        $this->permissions->method('isTargetProtected')->with(2)->willReturn(false);

        $this->warningRepository->method('save')->willReturnCallback(static function (object $w): void {
            if ($w instanceof UserWarning && $w->id === null) {
                $w->id = 10;
            }
        });

        $this->warningRepository->method('activePoints')->with(2)->willReturn(30);

        $request = (new Psr7Request('POST', '/api/v1/profile/2/warn'))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody(['custom_reason' => 'Spamming threads', 'points' => 30]);

        $response = $this->controller->warn($request, 2);
        self::assertSame(201, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(10, $body['data']['warning_id']);
        self::assertSame(30, $body['data']['total_points']);
    }

    public function testBanFailsWhenReasonIsEmpty(): void
    {
        $request = (new Psr7Request('POST', '/api/v1/profile/2/ban'))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody(['reason' => '']);

        $response = $this->controller->ban($request, 2);
        self::assertSame(422, $response->getStatusCode());
    }

    public function testBanSucceedsWhenAuthorized(): void
    {
        $this->permissions->method('canBanUser')->with(1, 2, 'site', null)->willReturn(true);
        $this->permissions->method('isTargetProtected')->with(2)->willReturn(false);

        $targetUser = new User();
        $targetUser->id = 2;
        $this->users->method('find')->with(2)->willReturn($targetUser);

        $this->banRepository->method('findActiveSiteBan')->with(2)->willReturn(null);
        $this->banRepository->method('save')->willReturnCallback(static function (UserBan $b): void {
            if ($b->id === null) {
                $b->id = 55;
            }
        });

        $request = (new Psr7Request('POST', '/api/v1/profile/2/ban'))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody(['scope' => 'site', 'reason' => 'Repeated violations']);

        $response = $this->controller->ban($request, 2);
        self::assertSame(201, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(55, $body['data']['ban_id']);
    }

    public function testRevokeBanCallsService(): void
    {
        $this->permissions->method('canAccessPanel')->with(1)->willReturn(true);

        $activeBan = new UserBan();
        $activeBan->id = 55;
        $activeBan->user_id = 2;
        $activeBan->scope = 'site';
        $activeBan->expires_at = date('Y-m-d H:i:s', time() + 86400);

        $this->banRepository->method('find')->with(55)->willReturn($activeBan);

        $request = (new Psr7Request('POST', '/api/v1/profile/2/revoke-ban/55'))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody(['reason' => 'Reformed']);

        $response = $this->controller->revokeBan($request, 2, 55);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testRevokeWarningCallsEngine(): void
    {
        $this->permissions->method('canAccessPanel')->with(1)->willReturn(true);

        $activeWarning = new UserWarning();
        $activeWarning->id = 10;
        $activeWarning->user_id = 2;
        $activeWarning->status = 'active';

        $this->warningRepository->method('findById')->with(10)->willReturn($activeWarning);
        $this->warningRepository->method('activePoints')->with(2)->willReturn(0);

        $request = (new Psr7Request('POST', '/api/v1/profile/2/revoke-warning/10'))
            ->withAttribute('auth_user_id', 1);

        $response = $this->controller->revokeWarning($request, 2, 10);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testChangeRoleDisallowsSelfRoleChange(): void
    {
        $this->permissions->method('isSuperAdmin')->with(1)->willReturn(true);

        $request = (new Psr7Request('POST', '/api/v1/profile/1/change-role'))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody(['role_id' => 2]);

        $response = $this->controller->changeRole($request, 1);
        self::assertSame(403, $response->getStatusCode());
    }

    public function testChangeRoleUpdatesUserRoleSuccessfully(): void
    {
        $this->permissions->method('isSuperAdmin')->with(1)->willReturn(true);
        $this->permissions->method('isTargetProtected')->with(2)->willReturn(false);

        $targetUser = new User();
        $targetUser->id = 2;
        $targetUser->role_id = 3;

        $this->users->method('find')->with(2)->willReturn($targetUser);

        $targetRole = new Role();
        $targetRole->id = 4;
        $targetRole->code = 'moderator';

        $this->roles->method('find')->with(4)->willReturn($targetRole);
        $this->users->expects(self::once())->method('save');

        $request = (new Psr7Request('POST', '/api/v1/profile/2/change-role'))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody(['role_id' => 4]);

        $response = $this->controller->changeRole($request, 2);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(3, $body['data']['old_role_id']);
        self::assertSame(4, $body['data']['new_role_id']);
    }

    public function testRolesListReturnsFilteredRoles(): void
    {
        $this->permissions->method('canAccessPanel')->with(2)->willReturn(true);
        $this->permissions->method('isSuperAdmin')->with(2)->willReturn(false);

        $role1 = new Role();
        $role1->id = 1;
        $role1->name = 'Super Admin';
        $role1->code = 'super_admin';

        $role2 = new Role();
        $role2->id = 2;
        $role2->name = 'Moderator';
        $role2->code = 'moderator';

        $this->roles->method('findAll')->willReturn([$role1, $role2]);

        $request = (new Psr7Request('GET', '/api/v1/profile/roles'))
            ->withAttribute('auth_user_id', 2);

        $response = $this->controller->roles($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertCount(1, $body['data']['roles']);
        self::assertSame('moderator', $body['data']['roles'][0]['code']);
    }
}
