<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Migrations;

use App\Database\MemoryPdo;
use App\Database\Migration;
use App\Database\MigrationDatabase;
use App\Database\Query\QueryBuilder;
use PDO;

class SeedMediaLibraryPermissionsMigration extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);

        if (!$this->hasTable($pdo, 'roles') || !$this->hasTable($pdo, 'permissions') || !$this->hasTable($pdo, 'role_permissions')) {
            return;
        }

        $conn = $pdo instanceof MigrationDatabase ? $pdo->getPdo() : $pdo;

        $perms = [
            'media.view' => 'permissions.media.view',
            'media.search' => 'permissions.media.search',
            'media.manage' => 'permissions.media.manage',
            'library.view' => 'permissions.library.view',
            'library.manage' => 'permissions.library.manage',
            'library.view_private' => 'permissions.library.view_private',
            'custom_lists.view' => 'permissions.custom_lists.view',
            'custom_lists.manage' => 'permissions.custom_lists.manage',
            'custom_lists.view_private' => 'permissions.custom_lists.view_private',
            'tier_lists.view' => 'permissions.tier_lists.view',
            'tier_lists.manage' => 'permissions.tier_lists.manage',
            'tier_lists.view_private' => 'permissions.tier_lists.view_private',
            'tier_templates.view' => 'permissions.tier_templates.view',
            'tier_templates.manage' => 'permissions.tier_templates.manage',
            'tier_templates.review' => 'permissions.tier_templates.review',
            'media_lists.like' => 'permissions.media_lists.like',
        ];

        $now = date('Y-m-d H:i:s');

        $adminRoleIds = (new QueryBuilder($conn))
            ->table('roles')
            ->where(function (QueryBuilder $q): void {
                $q->whereIn('code', ['admin', 'administrator', 'super_admin'])
                  ->orWhereIn('slug', ['admin', 'administrator', 'super_admin']);
            })
            ->pluck('id');

        $modRoleIds = (new QueryBuilder($conn))
            ->table('roles')
            ->where(function (QueryBuilder $q): void {
                $q->whereIn('code', ['moderator'])
                  ->orWhereIn('slug', ['moderator']);
            })
            ->pluck('id');

        $memberRoleIds = (new QueryBuilder($conn))
            ->table('roles')
            ->where(function (QueryBuilder $q): void {
                $q->whereIn('code', ['member', 'vip'])
                  ->orWhereIn('slug', ['member', 'vip', 'vip_member']);
            })
            ->pluck('id');

        $guestRoleIds = (new QueryBuilder($conn))
            ->table('roles')
            ->where(function (QueryBuilder $q): void {
                $q->whereIn('code', ['guest'])
                  ->orWhereIn('slug', ['guest']);
            })
            ->pluck('id');

        foreach ($perms as $slug => $name) {
            $existing = (new QueryBuilder($conn))
                ->table('permissions')
                ->where('slug', $slug)
                ->value('id');

            if ($existing === null) {
                $permId = (int)(new QueryBuilder($conn))
                    ->table('permissions')
                    ->insertGetId([
                        'name' => $name,
                        'slug' => $slug,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
            } else {
                $permId = (int)$existing;
            }

            $assignRole = static function (int $roleId, int $pId) use ($conn): void {
                $exists = (new QueryBuilder($conn))
                    ->table('role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $pId)
                    ->exists();

                if (!$exists) {
                    (new QueryBuilder($conn))
                        ->table('role_permissions')
                        ->insert([
                            'role_id' => $roleId,
                            'permission_id' => $pId,
                        ]);
                }
            };

            foreach ($adminRoleIds as $rId) {
                $assignRole((int)$rId, $permId);
            }

            if (!in_array($slug, ['media.manage'], true)) {
                foreach ($modRoleIds as $rId) {
                    $assignRole((int)$rId, $permId);
                }
            }

            if (in_array($slug, [
                'media.view', 'media.search',
                'library.view', 'library.manage',
                'custom_lists.view', 'custom_lists.manage',
                'tier_lists.view', 'tier_lists.manage',
                'tier_templates.view', 'tier_templates.manage',
                'media_lists.like',
            ], true)) {
                foreach ($memberRoleIds as $rId) {
                    $assignRole((int)$rId, $permId);
                }
            }

            if (in_array($slug, [
                'media.view', 'media.search',
                'library.view', 'custom_lists.view',
                'tier_lists.view', 'tier_templates.view',
            ], true)) {
                foreach ($guestRoleIds as $rId) {
                    $assignRole((int)$rId, $permId);
                }
            }
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);

        if (!$this->hasTable($pdo, 'permissions') || !$this->hasTable($pdo, 'role_permissions')) {
            return;
        }

        $conn = $pdo instanceof MigrationDatabase ? $pdo->getPdo() : $pdo;

        $slugs = [
            'media.view', 'media.search', 'media.manage',
            'library.view', 'library.manage', 'library.view_private',
            'custom_lists.view', 'custom_lists.manage', 'custom_lists.view_private',
            'tier_lists.view', 'tier_lists.manage', 'tier_lists.view_private',
            'tier_templates.view', 'tier_templates.manage', 'tier_templates.review',
            'media_lists.like',
        ];

        $permIds = (new QueryBuilder($conn))
            ->table('permissions')
            ->whereIn('slug', $slugs)
            ->pluck('id');

        if ($permIds !== []) {
            $cleanPermIds = array_map('intval', $permIds);
            (new QueryBuilder($conn))
                ->table('role_permissions')
                ->whereIn('permission_id', $cleanPermIds)
                ->delete();

            (new QueryBuilder($conn))
                ->table('permissions')
                ->whereIn('id', $cleanPermIds)
                ->delete();
        }
    }
}
