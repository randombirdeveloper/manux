<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $perms = [
            'profile.upload_avatar' => 'permissions.profile.upload_avatar',
            'profile.upload_cover' => 'permissions.profile.upload_cover',
        ];

        $now = date('Y-m-d H:i:s');

        $rolesStmt = $pdo->prepare("SELECT id FROM roles WHERE code IN ('admin', 'administrator', 'super_admin', 'moderator', 'vip_member') OR slug IN ('admin', 'administrator', 'super_admin', 'moderator', 'vip_member')");
        $rolesStmt->execute();
        $roleIds = $rolesStmt->fetchAll(\PDO::FETCH_COLUMN);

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

            foreach ($roleIds as $rId) {
                $chk->execute([$rId, $permId]);
                if ((int)$chk->fetchColumn() === 0) {
                    $assign->execute([$rId, $permId]);
                }
            }
        }
    }

    public function down(object $pdo): void
    {
        $slugs = [
            'profile.upload_avatar',
            'profile.upload_cover',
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
