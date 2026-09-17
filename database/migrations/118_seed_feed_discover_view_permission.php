<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $perms = [
            'theme.pagebuilder.publish' => 'permissions.theme.pagebuilder_publish',
            'feed.discover.view' => 'permissions.feed.discover_view',
        ];

        $now = date('Y-m-d H:i:s');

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

            
            if ($slug === 'feed.discover.view') {
                $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE code IN ('admin', 'moderator', 'member', 'vip') OR slug IN ('admin', 'moderator', 'member', 'vip')");
                $roleStmt->execute();
                $roleIds = $roleStmt->fetchAll(\PDO::FETCH_COLUMN);

                $chk = $pdo->prepare('SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND permission_id = ?');
                $assign = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');

                foreach ($roleIds as $rId) {
                    $chk->execute([$rId, $permId]);
                    if ((int)$chk->fetchColumn() === 0) {
                        $assign->execute([$rId, $permId]);
                    }
                }
            }

            
            if ($slug === 'theme.pagebuilder.publish') {
                $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE code IN ('admin', 'super_admin') OR slug IN ('admin', 'super_admin')");
                $roleStmt->execute();
                $roleIds = $roleStmt->fetchAll(\PDO::FETCH_COLUMN);

                $chk = $pdo->prepare('SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND permission_id = ?');
                $assign = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');

                foreach ($roleIds as $rId) {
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
        $stmt = $pdo->prepare("SELECT id FROM permissions WHERE slug IN ('feed.discover.view', 'theme.pagebuilder.publish')");
        $stmt->execute();
        $permIds = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        if ($permIds !== []) {
            $in = implode(',', array_map('intval', $permIds));
            $pdo->exec("DELETE FROM role_permissions WHERE permission_id IN ({$in})");
            $pdo->exec("DELETE FROM permissions WHERE id IN ({$in})");
        }
    }
};
