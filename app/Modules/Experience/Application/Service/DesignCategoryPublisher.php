<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Database\MemoryPdo;
use App\Exceptions\ValidationException;
use PDO;

class DesignCategoryPublisher
{
    public function applyCategoryMutations(PDO|MemoryPdo $pdo, string $tenantId, int $userId, array $mutations): int
    {
        $beforeStmt = $pdo->prepare('SELECT id, parent_id, order_position FROM categories ORDER BY order_position ASC');
        $beforeStmt->execute();
        $snapshotBefore = $beforeStmt->fetchAll(PDO::FETCH_ASSOC);

        $forUpdate = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite' ? ' FOR UPDATE' : '';
        $treeStateStmt = $pdo->prepare("SELECT tree_version FROM category_tree_state WHERE tenant_id = ?{$forUpdate}");
        $treeStateStmt->execute([$tenantId]);
        $currentTreeVer = $treeStateStmt->fetchColumn();

        if ($currentTreeVer === false) {
            $insTreeState = $pdo->prepare('INSERT INTO category_tree_state (tenant_id, tree_version, updated_at) VALUES (?, 1, ?)');
            $insTreeState->execute([$tenantId, date('Y-m-d H:i:s')]);
            $currentTreeVer = 1;
        } else {
            $currentTreeVer = (int)$currentTreeVer;
        }

        $nextTreeVer = $currentTreeVer + 1;

        $updCat = $pdo->prepare('UPDATE categories SET parent_id = ?, order_position = ? WHERE id = ?');
        foreach ($mutations as $mut) {
            $catId = (int)($mut['id'] ?? 0);
            $parentId = isset($mut['parent_id']) && $mut['parent_id'] !== '' && (int)$mut['parent_id'] > 0
                ? (int)$mut['parent_id']
                : null;
            $orderPos = (int)($mut['order_position'] ?? 0);

            if ($catId <= 0) {
                continue;
            }

            if ($parentId === $catId) {
                $selfParentMsg = function_exists('__') ? (string)__('builder.category_self_parent_error', [], 'Kategori kendisinin üst kategorisi olamaz.') : 'Kategori kendisinin üst kategorisi olamaz.';
                throw new ValidationException(['category' => [$selfParentMsg]]);
            }

            $updCat->execute([$parentId, $orderPos, $catId]);
        }

        $afterStmt = $pdo->prepare('SELECT id, parent_id, order_position FROM categories ORDER BY order_position ASC');
        $afterStmt->execute();
        $snapshotAfter = $afterStmt->fetchAll(PDO::FETCH_ASSOC);

        $insCatRev = $pdo->prepare('
            INSERT INTO category_tree_revisions (tenant_id, release_id, tree_version, author_id, snapshot_before_json, snapshot_after_json, created_at)
            VALUES (?, NULL, ?, ?, ?, ?, ?)
        ');
        $now = date('Y-m-d H:i:s');
        $insCatRev->execute([
            $tenantId,
            $nextTreeVer,
            $userId,
            json_encode($snapshotBefore, JSON_UNESCAPED_UNICODE),
            json_encode($snapshotAfter, JSON_UNESCAPED_UNICODE),
            $now,
        ]);

        $updTreeState = $pdo->prepare('UPDATE category_tree_state SET tree_version = ?, updated_at = ? WHERE tenant_id = ?');
        $updTreeState->execute([$nextTreeVer, $now, $tenantId]);

        return $nextTreeVer;
    }
}
