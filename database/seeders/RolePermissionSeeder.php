<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\Permission;
use App\Domain\Entities\Role;
use App\Domain\Entities\RoleTranslation;
use App\I18n\Translator;
use App\Security\PermissionRegistry;
use App\Security\PermissionSynchronizer;

class RolePermissionSeeder extends Seeder
{
    private PermissionRegistry $registry;
    private PermissionSynchronizer $synchronizer;

    public function __construct(
        ?PermissionRegistry $registry = null,
        ?PermissionSynchronizer $synchronizer = null
    ) {
        $this->registry = $registry ?? PermissionRegistry::getInstance();
        $this->synchronizer = $synchronizer ?? new PermissionSynchronizer($this->registry);
    }

    public function run(EntityManager $em): void
    {
        $roles = $this->seedRoles($em);
        $permissions = $this->seedPermissions($em);
        $this->seedRolePermissions($em, $roles, $permissions);
    }

    public function seedRoles(EntityManager $em): array
    {
        $roleDefs = $this->getRoleDefinitions();

        $translators = [
            'tr' => new Translator('tr'),
            'en' => new Translator('en'),
            'de' => new Translator('de'),
        ];

        $roleEntities = [];
        foreach ($roleDefs as $code => $def) {
            $role = $em->findOneBy(Role::class, ['code' => $code])
                ?? $em->findOneBy(Role::class, ['slug' => $def['slug']]);

            $translatedName = $translators['tr']->trans($def['name']);
            $translatedDesc = $translators['tr']->trans($def['description']);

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

        foreach ($roleEntities as $code => $role) {
            if ($role->id === null) {
                continue;
            }
            $def = $roleDefs[$code] ?? null;
            if ($def === null) {
                continue;
            }

            foreach (['tr', 'en', 'de'] as $loc) {
                $locName = $translators[$loc]->trans($def['name']);
                $locDesc = $translators[$loc]->trans($def['description']);

                $existingTrans = $em->findOneBy(RoleTranslation::class, [
                    'role_id' => $role->id,
                    'locale' => $loc,
                ]);

                if ($existingTrans === null) {
                    $rt = new RoleTranslation();
                    $rt->role_id = $role->id;
                    $rt->locale = $loc;
                    $rt->name = $locName;
                    $rt->description = $locDesc;
                    $rt->badge_text = $locName;
                    $em->persist($rt);
                } else {
                    $existingTrans->name = $locName;
                    $existingTrans->description = $locDesc;
                    $existingTrans->badge_text = $locName;
                    $em->persist($existingTrans);
                }
            }
        }

        $em->flush();
        return $roleEntities;
    }

    public function seedPermissions(EntityManager $em): array
    {
        $definitions = $this->registry->getAllDefinitions();
        $entities = [];

        foreach ($definitions as $slug => $def) {
            $perm = $em->findOneBy(Permission::class, ['slug' => $slug]);
            if ($perm === null) {
                $perm = new Permission();
                $perm->name = $def->labelKey;
                $perm->slug = $slug;
                $em->persist($perm);
            } else {
                $perm->name = $def->labelKey;
                $em->persist($perm);
            }
            $entities[$slug] = $perm;
        }

        $em->flush();
        return $entities;
    }

    public function seedRolePermissions(EntityManager $em, array $roles, array $permissions): void
    {
        $this->synchronizer->sync($em);
    }

    public function getRoleDefinitions(): array
    {
        return [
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
    }
}
