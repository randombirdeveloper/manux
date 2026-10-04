<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\Permission;
use App\Domain\Entities\Role;
use App\Domain\Entities\RolePermission;
use App\I18n\Translator;

class RolePermissionSeeder extends Seeder
{
    public function run(EntityManager $em): void
    {
        $roles = $this->seedRoles($em);
        $permissions = $this->seedPermissions($em);
        $this->seedRolePermissions($em, $roles, $permissions);
    }

    public function seedRoles(EntityManager $em): array
    {
        $roleDefs = [
            'super_admin' => [
                'name' => 'seed.roles.super_admin.name',
                'slug' => 'super_admin',
                'code' => 'super_admin',
                'description' => 'seed.roles.super_admin.description',
                'is_system' => true,
                'is_default' => false,
            ],
            'administrator' => [
                'name' => 'seed.roles.administrator.name',
                'slug' => 'admin',
                'code' => 'administrator',
                'description' => 'seed.roles.administrator.description',
                'is_system' => true,
                'is_default' => false,
            ],
            'moderator' => [
                'name' => 'seed.roles.moderator.name',
                'slug' => 'moderator',
                'code' => 'moderator',
                'description' => 'seed.roles.moderator.description',
                'is_system' => true,
                'is_default' => false,
            ],
            'vip' => [
                'name' => 'seed.roles.vip.name',
                'slug' => 'vip',
                'code' => 'vip',
                'description' => 'seed.roles.vip.description',
                'is_system' => false,
                'is_default' => false,
            ],
            'member' => [
                'name' => 'seed.roles.member.name',
                'slug' => 'member',
                'code' => 'member',
                'description' => 'seed.roles.member.description',
                'is_system' => false,
                'is_default' => true,
            ],
            'banned' => [
                'name' => 'seed.roles.banned.name',
                'slug' => 'banned',
                'code' => 'banned',
                'description' => 'seed.roles.banned.description',
                'is_system' => true,
                'is_default' => false,
            ],
            'guest' => [
                'name' => 'seed.roles.guest.name',
                'slug' => 'guest',
                'code' => 'guest',
                'description' => 'seed.roles.guest.description',
                'is_system' => true,
                'is_default' => false,
            ],
        ];

        $translator = new Translator('tr');
        $roleEntities = [];
        foreach ($roleDefs as $code => $def) {
            $role = $em->findOneBy(Role::class, ['code' => $code])
                ?? $em->findOneBy(Role::class, ['slug' => $def['slug']]);

            $translatedName = $translator->trans($def['name']);
            $translatedDesc = $translator->trans($def['description']);

            if ($role === null) {
                $role = new Role();
                $role->name = $translatedName;
                $role->slug = $def['slug'];
                $role->code = $def['code'];
                $role->description = $translatedDesc;
                $role->is_system = $def['is_system'];
                $role->is_default = $def['is_default'];
                $role->badge = (string)json_encode(['text' => $def['name'], 'css' => 'bg-brand-600 text-white border-brand-600'], JSON_THROW_ON_ERROR);
                $em->persist($role);
            } else {
                $role->name = $translatedName;
                $role->description = $translatedDesc;
                $role->code = $def['code'];
                $role->is_system = $def['is_system'];
                $role->is_default = $def['is_default'];
                $role->badge = (string)json_encode(['text' => $def['name'], 'css' => 'bg-brand-600 text-white border-brand-600'], JSON_THROW_ON_ERROR);
                $em->persist($role);
            }

            $roleEntities[$code] = $role;
        }

        $em->flush();
        return $roleEntities;
    }

    public function seedPermissions(EntityManager $em): array
    {
        $permissionSlugs = [
            'thread.view', 'thread.create', 'thread.edit', 'thread.edit_any', 'thread.delete',
            'thread.delete_any', 'thread.lock', 'thread.pin', 'post.view', 'post.create',
            'post.edit', 'post.edit_any', 'post.delete', 'post.delete_any', 'category.view',
            'category.create', 'category.edit', 'category.delete', 'member.view', 'member.create',
            'member.edit', 'member.delete', 'member.edit_role', 'role.view', 'role.create',
            'role.edit', 'role.delete', 'theme.view', 'theme.customize', 'theme.install',
            'theme.pagebuilder.use', 'theme.pagebuilder.publish',
            'plugin.view', 'plugin.manage', 'language.view', 'language.edit', 'pm.send',
            'pm.view_all', 'moderation.view', 'moderation.act', 'settings.view', 'settings.edit',
            'system.logs', 'system.backups', 'system.admin_access', 'admin.builder', 'admin.themes',
            'admin.plugins', 'admin.languages', 'admin.categories', 'admin.topics', 'admin.members',
            'admin.roles', 'admin.contact', 'admin.social', 'admin.private_messages', 'admin.settings',
        ];

        $entities = [];
        foreach ($permissionSlugs as $slug) {
            $perm = $em->findOneBy(Permission::class, ['slug' => $slug]);
            if ($perm === null) {
                $perm = new Permission();
                $perm->name = 'seed.permissions.' . str_replace('.', '_', $slug);
                $perm->slug = $slug;
                $em->persist($perm);
            } else {
                $perm->name = 'seed.permissions.' . str_replace('.', '_', $slug);
                $em->persist($perm);
            }
            $entities[$slug] = $perm;
        }

        $em->flush();
        return $entities;
    }

    public function seedRolePermissions(EntityManager $em, array $roles, array $permissions): void
    {
        $memberSlugs = ['thread.view', 'thread.create', 'thread.edit', 'thread.delete', 'post.view', 'post.create', 'post.edit', 'post.delete', 'category.view', 'member.view', 'pm.send'];
        $moderatorSlugs = array_merge($memberSlugs, ['thread.edit_any', 'thread.delete_any', 'thread.lock', 'thread.pin', 'post.edit_any', 'post.delete_any', 'moderation.view', 'moderation.act']);

        foreach ($roles as $code => $role) {
            if ($role->id === null) {
                continue;
            }

            foreach ($permissions as $slug => $perm) {
                if ($perm->id === null) {
                    continue;
                }

                $shouldHave = false;
                if ($code === 'super_admin' || $code === 'administrator') {
                    $shouldHave = true;
                } elseif ($code === 'moderator' && in_array($slug, $moderatorSlugs, true)) {
                    $shouldHave = true;
                } elseif ($code === 'member' && in_array($slug, $memberSlugs, true)) {
                    $shouldHave = true;
                }

                if ($shouldHave) {
                    $existing = $em->findOneBy(RolePermission::class, [
                        'role_id' => $role->id,
                        'permission_id' => $perm->id,
                    ]);

                    if ($existing === null) {
                        $rp = new RolePermission();
                        $rp->role_id = $role->id;
                        $rp->permission_id = $perm->id;
                        $em->persist($rp);
                    }
                }
            }
        }

        $em->flush();
    }
}
