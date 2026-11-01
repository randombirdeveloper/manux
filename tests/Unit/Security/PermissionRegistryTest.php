<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use Framework\Contracts\Security\PermissionKeyInterface;
use App\Domain\Attributes\PermissionMetadata;
use App\Domain\Enums\SystemCapability;
use App\Plugins\BlogPlugin\BlogPermission;
use App\Plugins\MediaLibraryPlugin\MediaLibraryPermission;
use App\Security\PermissionRegistry;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PermissionRegistryTest extends TestCase
{
    private PermissionRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = PermissionRegistry::resetInstance();
        $this->registry->registerEnum(BlogPermission::class, 'BlogPlugin');
        $this->registry->registerEnum(MediaLibraryPermission::class, 'MediaLibraryPlugin');
    }

    public function testRegistryContainsAllSystemCapabilities(): void
    {
        foreach (SystemCapability::cases() as $cap) {
            self::assertTrue(
                $this->registry->has($cap),
                "Registry must contain SystemCapability::{$cap->name} ({$cap->value})"
            );
            $def = $this->registry->get($cap);
            self::assertNotNull($def);
            self::assertSame($cap->value, $def->key);
            self::assertNotEmpty($def->group);
            self::assertNotEmpty($def->labelKey);
        }
    }

    public function testRegistryContainsPluginPermissions(): void
    {
        $this->registry->registerEnum(BlogPermission::class, 'BlogPlugin');
        $this->registry->registerEnum(MediaLibraryPermission::class, 'MediaLibraryPlugin');

        foreach (BlogPermission::cases() as $cap) {
            self::assertTrue($this->registry->has($cap), "Registry must contain BlogPermission::{$cap->name}");
        }

        foreach (MediaLibraryPermission::cases() as $cap) {
            self::assertTrue($this->registry->has($cap), "Registry must contain MediaLibraryPermission::{$cap->name}");
        }
    }

    public function testNormalizeResolvesEnumAndStrings(): void
    {
        self::assertSame('system.admin_access', $this->registry->normalize(SystemCapability::ADMIN_ACCESS));
        self::assertSame('system.admin_access', $this->registry->normalize('system.admin_access'));
        self::assertSame('system.admin_access', $this->registry->normalize('admin.access'));
    }

    public function testNormalizeResolvesLegacyAliases(): void
    {
        self::assertSame('thread.manage', $this->registry->normalize('admin.topics'));
        self::assertSame('member.create', $this->registry->normalize('admin.members'));
        self::assertSame('blog.create', $this->registry->normalize('blog.posts.create'));
    }

    public function testCircularAliasLoopDetection(): void
    {
        $reg = new PermissionRegistry();
        $reg->registerAlias('loop.a', 'loop.b');
        $reg->registerAlias('loop.b', 'loop.c');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Circular alias');
        $reg->registerAlias('loop.c', 'loop.a');
    }

    public function testCompoundPermissionImplications(): void
    {
        $impliedByThreadManage = $this->registry->getImpliedPermissions(SystemCapability::THREAD_MANAGE);
        self::assertContains('thread.edit_any', $impliedByThreadManage);

        $implyingThreadEditAny = $this->registry->getImplyingPermissions(SystemCapability::THREAD_EDIT_ANY);
        self::assertContains('thread.manage', $implyingThreadEditAny);

        $implyingCategoryEdit = $this->registry->getImplyingPermissions(SystemCapability::CATEGORY_EDIT);
        self::assertContains('category.manage', $implyingCategoryEdit);
    }

    public function testDuplicateSlugRegistrationThrowsException(): void
    {
        $reg = new PermissionRegistry();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate permission slug');
        $reg->registerEnum(SystemCapability::class, 'foreign_owner');
    }

    public function testGroupedCatalogGeneration(): void
    {
        $catalogEn = $this->registry->getGroupedCatalog('en');
        self::assertNotEmpty($catalogEn);
        self::assertArrayHasKey('system', $catalogEn);
        self::assertArrayHasKey('threads', $catalogEn);
        self::assertArrayHasKey('moderation', $catalogEn);

        $catalogTr = $this->registry->getGroupedCatalog('tr');
        self::assertNotEmpty($catalogTr);
        self::assertArrayHasKey('system', $catalogTr);
    }

    public function testDefaultRoleMatrix(): void
    {
        $matrix = $this->registry->getDefaultRoleMatrix();
        self::assertArrayHasKey('super_admin', $matrix);
        self::assertArrayHasKey('administrator', $matrix);
        self::assertArrayHasKey('moderator', $matrix);
        self::assertArrayHasKey('member', $matrix);
        self::assertArrayHasKey('guest', $matrix);

        self::assertContains('system.root', $matrix['super_admin']);
        self::assertContains('system.admin_access', $matrix['administrator']);
        self::assertContains('moderation.panel_access', $matrix['moderator']);
        self::assertContains('thread.create', $matrix['member']);
        self::assertContains('thread.view', $matrix['guest']);
        self::assertContains('thread.create', $matrix['guest']);
        self::assertContains('post.create', $matrix['guest']);
    }
}
