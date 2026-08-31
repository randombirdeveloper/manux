<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class DefaultRoleMappingTest extends TestCase
{
    public function testUserEntityDefaultRoleIdIsMember(): void
    {
        $user = new User();
        $this->assertSame(Role::ROLE_MEMBER, $user->role_id);
    }

    public function testSettingsSchemaDefaultsForRoles(): void
    {
        $schemaManager = new SettingsSchemaManager();

        $memberRoleSetting = $schemaManager->getSetting('default_member_role_id');
        $guestRoleSetting = $schemaManager->getSetting('default_guest_role_id');
        $bannedRoleSetting = $schemaManager->getSetting('default_banned_role_id');

        $this->assertSame(Role::ROLE_MEMBER, (int)$memberRoleSetting);
        $this->assertSame(Role::ROLE_GUEST, (int)$guestRoleSetting);
        $this->assertSame(Role::ROLE_BANNED, (int)$bannedRoleSetting);
    }
}
