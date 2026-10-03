<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Exceptions\ValidationException;
use PDO;

class DesignCategoryPublisher
{
    public function applyCategoryMutations(Connection|PDO|MemoryPdo $pdo, string $tenantId, int $userId, array $mutations): int
    {
        $conn = $pdo instanceof Connection ? $pdo : new Connection($pdo);

        $snapshotBefore = (new QueryBuilder($conn))
            ->table('categories')
            ->select('id', 'parent_id', 'order_position')
            ->orderBy('order_position', 'ASC')
            ->get();

        $treeState = (new QueryBuilder($conn))
            ->table('category_tree_state')
            ->select('tree_version')
            ->where('tenant_id', $tenantId)
            ->lockForUpdate()
            ->first();

        if (!$treeState) {
            (new QueryBuilder($conn))->table('category_tree_state')->insert([
                'tenant_id' => $tenantId,
                'tree_version' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $currentTreeVer = 1;
        } else {
            $currentTreeVer = (int)$treeState['tree_version'];
        }

        $nextTreeVer = $currentTreeVer + 1;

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

            (new QueryBuilder($conn))
                ->table('categories')
                ->where('id', $catId)
                ->update([
                    'parent_id' => $parentId,
                    'order_position' => $orderPos,
                ]);
        }

        $snapshotAfter = (new QueryBuilder($conn))
            ->table('categories')
            ->select('id', 'parent_id', 'order_position')
            ->orderBy('order_position', 'ASC')
            ->get();

        $now = date('Y-m-d H:i:s');
        (new QueryBuilder($conn))->table('category_tree_revisions')->insert([
            'tenant_id' => $tenantId,
            'release_id' => null,
            'tree_version' => $nextTreeVer,
            'author_id' => $userId,
            'snapshot_before_json' => json_encode($snapshotBefore, JSON_UNESCAPED_UNICODE),
            'snapshot_after_json' => json_encode($snapshotAfter, JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
        ]);

        (new QueryBuilder($conn))
            ->table('category_tree_state')
            ->where('tenant_id', $tenantId)
            ->update([
                'tree_version' => $nextTreeVer,
                'updated_at' => $now,
            ]);

        return $nextTreeVer;
    }
}
