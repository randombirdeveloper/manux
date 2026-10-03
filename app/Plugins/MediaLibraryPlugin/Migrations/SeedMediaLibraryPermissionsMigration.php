<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Migrations;

use App\Database\Migration;
use PDO;

class SeedMediaLibraryPermissionsMigration extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);

        if (!$this->hasTable($pdo, 'roles') || !$this->hasTable($pdo, 'permissions') || !$this->hasTable($pdo, 'role_permissions')) {
            return;
        }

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
        ];

        $now = date('Y-m-d H:i:s');

        $adminRolesStmt = $pdo->prepare("SELECT id FROM roles WHERE code IN ('admin', 'administrator', 'super_admin') OR slug IN ('admin', 'administrator', 'super_admin')");
        $adminRolesStmt->execute();
        $adminRoleIds = $adminRolesStmt->fetchAll(PDO::FETCH_COLUMN);

        $modRolesStmt = $pdo->prepare("SELECT id FROM roles WHERE code IN ('moderator') OR slug IN ('moderator')");
        $modRolesStmt->execute();
        $modRoleIds = $modRolesStmt->fetchAll(PDO::FETCH_COLUMN);

        $memberRolesStmt = $pdo->prepare("SELECT id FROM roles WHERE code IN ('member', 'vip') OR slug IN ('member', 'vip', 'vip_member')");
        $memberRolesStmt->execute();
        $memberRoleIds = $memberRolesStmt->fetchAll(PDO::FETCH_COLUMN);

        $guestRolesStmt = $pdo->prepare("SELECT id FROM roles WHERE code IN ('guest') OR slug IN ('guest')");
        $guestRolesStmt->execute();
        $guestRoleIds = $guestRolesStmt->fetchAll(PDO::FETCH_COLUMN);

        $chk = $pdo->prepare('SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND permission_id = ?');
        $assign = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');

        foreach ($perms as $slug => $name) {
            $stmt = $pdo->prepare('SELECT id FROM permissions WHERE slug = ?');
            $stmt->execute([$slug]);
            $existing = $stmt->fetchColumn();
            if (!$existing) {
                $ins = $pdo->prepare('INSERT INTO permissions (name, slug, created_at, updated_at) VALUES (?, ?, ?, ?)');
                $ins->execute([$name, $slug, $now, $now]);
                $permId = (int)$pdo->lastInsertId();
            } else {
                $permId = (int)$existing;
            }

            foreach ($adminRoleIds as $rId) {
                $chk->execute([$rId, $permId]);
                if ((int)$chk->fetchColumn() === 0) {
                    $assign->execute([$rId, $permId]);
                }
            }

            if (!in_array($slug, ['media.manage'], true)) {
                foreach ($modRoleIds as $rId) {
                    $chk->execute([$rId, $permId]);
                    if ((int)$chk->fetchColumn() === 0) {
                        $assign->execute([$rId, $permId]);
                    }
                }
            }

            if (in_array($slug, [
                'media.view', 'media.search',
                'library.view', 'library.manage',
                'custom_lists.view', 'custom_lists.manage',
                'tier_lists.view', 'tier_lists.manage',
                'tier_templates.view', 'tier_templates.manage',
            ], true)) {
                foreach ($memberRoleIds as $rId) {
                    $chk->execute([$rId, $permId]);
                    if ((int)$chk->fetchColumn() === 0) {
                        $assign->execute([$rId, $permId]);
                    }
                }
            }

            if (in_array($slug, [
                'media.view', 'media.search',
                'library.view', 'custom_lists.view',
                'tier_lists.view', 'tier_templates.view',
            ], true)) {
                foreach ($guestRoleIds as $rId) {
                    $chk->execute([$rId, $permId]);
                    if ((int)$chk->fetchColumn() === 0) {
                        $assign->execute([$rId, $permId]);
                    }
                }
            }
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);

        if (!$this->hasTable($pdo, 'permissions') || !$this->hasTable($pdo, 'role_permissions')) {
            return;
        }

        $slugs = [
            'media.view', 'media.search', 'media.manage',
            'library.view', 'library.manage', 'library.view_private',
            'custom_lists.view', 'custom_lists.manage', 'custom_lists.view_private',
            'tier_lists.view', 'tier_lists.manage', 'tier_lists.view_private',
            'tier_templates.view', 'tier_templates.manage', 'tier_templates.review',
        ];

        $placeholders = implode(',', array_fill(0, count($slugs), '?'));
        $stmt = $pdo->prepare("SELECT id FROM permissions WHERE slug IN ({$placeholders})");
        $stmt->execute($slugs);
        $permIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if ($permIds !== []) {
            $in = implode(',', array_map('intval', $permIds));
            $pdo->exec("DELETE FROM role_permissions WHERE permission_id IN ({$in})");
            $pdo->exec("DELETE FROM permissions WHERE id IN ({$in})");
        }
    }
}
