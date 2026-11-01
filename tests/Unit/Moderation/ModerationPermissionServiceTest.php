<?php

declare(strict_types=1);

namespace Tests\Unit\Moderation;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Application\Moderation\ModerationPermissionService;
use App\Domain\Entities\Category;
use App\Domain\Entities\CategoryModerator;
use App\Domain\Entities\Role;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Repositories\CategoryModeratorRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class ModerationPermissionServiceTest extends TestCase
{
    private PrincipalAuthorizationInterface $auth;
    private CategoryModeratorRepositoryInterface $categoryModerators;
    private UserRepositoryInterface $users;
    private RoleRepositoryInterface $roles;
    private CategoryRepositoryInterface $categories;
    private ThreadRepositoryInterface $threads;
    private PostRepositoryInterface $posts;
    private ThreadPrefixRepositoryInterface $prefixes;
    private ModerationPermissionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->auth = $this->createMock(PrincipalAuthorizationInterface::class);
        $this->categoryModerators = $this->createMock(CategoryModeratorRepositoryInterface::class);
        $this->users = $this->createMock(UserRepositoryInterface::class);
        $this->roles = $this->createMock(RoleRepositoryInterface::class);
        $this->categories = $this->createMock(CategoryRepositoryInterface::class);
        $this->threads = $this->createMock(ThreadRepositoryInterface::class);
        $this->posts = $this->createMock(PostRepositoryInterface::class);
        $this->prefixes = $this->createMock(ThreadPrefixRepositoryInterface::class);

        $this->service = new ModerationPermissionService(
            $this->auth,
            $this->categoryModerators,
            $this->users,
            $this->roles,
            $this->categories,
            $this->threads,
            $this->posts,
            $this->prefixes
        );
    }

    public function testSuperAdminBypassesChecks(): void
    {
        $this->auth->method('hasCapability')->willReturnCallback(function (int $userId, \App\Domain\Enums\SystemCapability|string $cap) {
            return $userId === 1 && ($cap === \App\Domain\Enums\SystemCapability::ROOT || $cap === 'system.root');
        });

        self::assertTrue($this->service->isSuperAdmin(1));
        self::assertTrue($this->service->canAccessPanel(1));
        self::assertTrue($this->service->hasGlobalScope(1));
        self::assertTrue($this->service->canModerateCategory(1, 42));
    }

    public function testPanelAccessDeniedWithoutPermission(): void
    {
        $this->users->method('find')->willReturn(null);
        $this->auth->method('allows')->with(5, self::callback(fn ($p) => $p === \App\Domain\Enums\SystemCapability::MODERATION_PANEL_ACCESS || $p === 'moderation.panel_access'))->willReturn(false);

        self::assertFalse($this->service->canAccessPanel(5));
    }

    public function testPanelAccessGrantedWithPermission(): void
    {
        $this->users->method('find')->willReturn(null);
        $this->auth->method('allows')->with(5, self::callback(fn ($p) => $p === \App\Domain\Enums\SystemCapability::MODERATION_PANEL_ACCESS || $p === 'moderation.panel_access'))->willReturn(true);

        self::assertTrue($this->service->canAccessPanel(5));
    }

    public function testGlobalModeratorCanModerateAnyCategory(): void
    {
        $this->users->method('find')->willReturn(null);
        $this->auth->method('allows')->with(5, self::callback(fn ($p) => $p === \App\Domain\Enums\SystemCapability::MODERATION_GLOBAL || $p === 'moderation.global'))->willReturn(true);

        self::assertTrue($this->service->canModerateCategory(5, 10));
        self::assertTrue($this->service->canModerateCategory(5, 999));
    }

    public function testCategoryModeratorDirectAssignment(): void
    {
        $this->categories->method('find')->willReturnCallback(function (int|string $id) {
            return new Category(['id' => (int)$id, 'parent_id' => null]);
        });
        $this->auth->method('allows')->willReturn(false);

        $mod = new CategoryModerator([
            'user_id' => 5,
            'category_id' => 10,
            'include_descendants' => false,
        ]);
        $this->categoryModerators->method('findByUser')->with(5)->willReturn([$mod]);

        self::assertTrue($this->service->canModerateCategory(5, 10));
        self::assertFalse($this->service->canModerateCategory(5, 20));
    }

    public function testCategoryModeratorWithDescendants(): void
    {
        $this->categories->method('find')->willReturnCallback(function (int|string $id) {
            if ((int)$id === 15) {
                return new Category(['id' => 15, 'parent_id' => 10]);
            }
            return new Category(['id' => 10, 'parent_id' => null]);
        });
        $this->auth->method('allows')->willReturn(false);

        $mod = new CategoryModerator([
            'user_id' => 5,
            'category_id' => 10,
            'include_descendants' => true,
        ]);
        $this->categoryModerators->method('findByUser')->with(5)->willReturn([$mod]);

        self::assertTrue($this->service->canModerateCategory(5, 15));
    }

    public function testCategoryModeratorWithoutDescendantsDeniesChild(): void
    {
        $this->categories->method('find')->willReturnCallback(function (int|string $id) {
            if ((int)$id === 15) {
                return new Category(['id' => 15, 'parent_id' => 10]);
            }
            return new Category(['id' => 10, 'parent_id' => null]);
        });
        $this->auth->method('allows')->willReturn(false);

        $mod = new CategoryModerator([
            'user_id' => 5,
            'category_id' => 10,
            'include_descendants' => false,
        ]);
        $this->categoryModerators->method('findByUser')->with(5)->willReturn([$mod]);

        self::assertFalse($this->service->canModerateCategory(5, 15));
    }

    public function testTwoSidedThreadMoveRequiresBothCategories(): void
    {
        $this->categories->method('find')->willReturnCallback(function (int|string $id) {
            return new Category(['id' => (int)$id, 'parent_id' => null]);
        });

        $this->auth->method('allows')->willReturnCallback(function (int $uid, \App\Domain\Enums\SystemCapability|string $perm) {
            $slug = $perm instanceof \App\Domain\Enums\SystemCapability ? $perm->value : (string)$perm;
            return $slug === 'moderation.move_thread';
        });

        $mod = new CategoryModerator([
            'user_id' => 5,
            'category_id' => 10,
            'include_descendants' => false,
        ]);
        $this->categoryModerators->method('findByUser')->with(5)->willReturn([$mod]);

        self::assertFalse($this->service->canMoveThread(5, 10, 20));
        self::assertFalse($this->service->canMoveThread(5, 20, 10));
        self::assertTrue($this->service->canMoveThread(5, 10, 10));
    }

    public function testStaffImmunityProtectsModeratorsFromOtherModerators(): void
    {
        $targetMod = new User([
            'id' => 8,
            'username' => 'other_mod',
            'role' => 'moderator',
        ]);
        $this->users->method('find')->willReturnCallback(function (int|string $id) use ($targetMod) {
            if ((int)$id === 8) {
                return $targetMod;
            }
            if ((int)$id === 5) {
                return new User(['id' => 5, 'username' => 'calling_mod', 'role' => 'moderator']);
            }
            return null;
        });

        $this->auth->method('hasCapability')->willReturnCallback(function (int $uid, \App\Domain\Enums\SystemCapability|string $cap) {
            if ($uid === 1 && ($cap === \App\Domain\Enums\SystemCapability::ROOT || $cap === 'system.root')) {
                return true;
            }
            if ($uid === 8 && ($cap === \App\Domain\Enums\SystemCapability::PROTECTED || $cap === 'system.protected')) {
                return true;
            }
            return false;
        });

        $this->auth->method('allows')->willReturn(true);

        self::assertFalse($this->service->canBanUser(5, 8, 'site'));
        self::assertTrue($this->service->canBanUser(1, 8, 'site'));
    }

    public function testBulkOperationAllOrNothingFailsOnFirstDisallowed(): void
    {
        $this->auth->method('allows')->willReturnCallback(function (int $userId, \App\Domain\Enums\SystemCapability|string $perm) {
            $slug = $perm instanceof \App\Domain\Enums\SystemCapability ? $perm->value : (string)$perm;
            return $slug === 'moderation.delete_thread';
        });

        $t1 = new Thread(['id' => 101, 'category_id' => 10]);
        $t2 = new Thread(['id' => 102, 'category_id' => 99]);

        $this->threads->method('find')->willReturnCallback(function (int|string $id) use ($t1, $t2) {
            return (int)$id === 101 ? $t1 : $t2;
        });

        $this->categories->method('find')->willReturnCallback(function (int|string $id) {
            return new Category(['id' => (int)$id, 'parent_id' => null]);
        });

        $mod = new CategoryModerator([
            'user_id' => 5,
            'category_id' => 10,
            'include_descendants' => false,
        ]);
        $this->categoryModerators->method('findByUser')->with(5)->willReturn([$mod]);

        self::assertFalse($this->service->validateBulkOperation(5, 'delete_thread', 'thread', [101, 102]));
        self::assertTrue($this->service->validateBulkOperation(5, 'delete_thread', 'thread', [101]));
    }
}
