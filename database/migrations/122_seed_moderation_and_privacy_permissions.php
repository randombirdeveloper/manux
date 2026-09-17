<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $perms = [
            'moderation.panel_access' => 'permissions.moderation.panel_access',
            'moderation.global' => 'permissions.moderation.global',
            'moderation.edit_thread' => 'permissions.moderation.edit_thread',
            'moderation.move_thread' => 'permissions.moderation.move_thread',
            'moderation.delete_thread' => 'permissions.moderation.delete_thread',
            'moderation.edit_post' => 'permissions.moderation.edit_post',
            'moderation.delete_post' => 'permissions.moderation.delete_post',
            'moderation.warn_user' => 'permissions.moderation.warn_user',
            'moderation.ban_category' => 'permissions.moderation.ban_category',
            'moderation.ban_site' => 'permissions.moderation.ban_site',
            'moderation.view_audit' => 'permissions.moderation.view_audit',
            'profiles.view_private' => 'permissions.profiles.view_private',
        ];

        $now = date('Y-m-d H:i:s');

        $adminRolesStmt = $pdo->prepare("SELECT id FROM roles WHERE code IN ('admin', 'administrator', 'super_admin') OR slug IN ('admin', 'administrator', 'super_admin')");
        $adminRolesStmt->execute();
        $adminRoleIds = $adminRolesStmt->fetchAll(\PDO::FETCH_COLUMN);

        $modRolesStmt = $pdo->prepare("SELECT id FROM roles WHERE code IN ('moderator') OR slug IN ('moderator')");
        $modRolesStmt->execute();
        $modRoleIds = $modRolesStmt->fetchAll(\PDO::FETCH_COLUMN);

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

            if ($slug !== 'moderation.global') {
                foreach ($modRoleIds as $rId) {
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
        $slugs = [
            'moderation.panel_access',
            'moderation.global',
            'moderation.edit_thread',
            'moderation.move_thread',
            'moderation.delete_thread',
            'moderation.edit_post',
            'moderation.delete_post',
            'moderation.warn_user',
            'moderation.ban_category',
            'moderation.ban_site',
            'moderation.view_audit',
            'profiles.view_private',
        ];

        $placeholders = implode(',', array_fill(0, count($slugs), '?'));
        $stmt = $pdo->prepare("SELECT id FROM permissions WHERE slug IN ({$placeholders})");
        $stmt->execute($slugs);
        $permIds = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        if ($permIds !== []) {
            $in = implode(',', array_map('intval', $permIds));
            $pdo->exec("DELETE FROM role_permissions WHERE permission_id IN ({$in})");
            $pdo->exec("DELETE FROM permissions WHERE id IN ({$in})");
        }
    }
};
