<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Database\MemoryPdo;
use PDO;

class DesignLayoutPublisher
{
    public function publishDocuments(
        PDO|MemoryPdo $pdo,
        string $tenantId,
        string $theme,
        int $userId,
        int $nextReleaseVersion,
        array $documents,
        string $now
    ): array {
        $manifest = [];

        foreach ($documents as $docScope => $docData) {
            $scopeKey = (string)($docData['settings']['page_type'] ?? ($docScope === 'shell' ? 'global' : $docScope));
            $slug = $docScope === 'shell' ? 'shell_global' : 'page_' . $scopeKey;
            $docName = ucfirst($docScope) . ' Layout (' . $scopeKey . ')';
            $jsonContent = json_encode($docData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $layoutStmt = $pdo->prepare('SELECT id FROM page_layouts WHERE tenant_id = ? AND slug = ? LIMIT 1');
            $layoutStmt->execute([$tenantId, $slug]);
            $layoutId = $layoutStmt->fetchColumn();

            if ($layoutId) {
                $layoutId = (int)$layoutId;
                $updLayout = $pdo->prepare('
                    UPDATE page_layouts 
                    SET layout_data = ?, theme = ?, scope = ?, scope_key = ?, schema_version = 3, updated_at = ?
                    WHERE id = ?
                ');
                $updLayout->execute([$jsonContent, $theme, $docScope, $scopeKey, $now, $layoutId]);
            } else {
                $insLayout = $pdo->prepare('
                    INSERT INTO page_layouts (name, slug, route_pattern, layout_data, is_active, tenant_id, theme, scope, scope_key, schema_version, created_at, updated_at)
                    VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, 3, ?, ?)
                ');
                $insLayout->execute([$docName, $slug, '/' . $scopeKey, $jsonContent, $tenantId, $theme, $docScope, $scopeKey, $now, $now]);
                $layoutId = (int)$pdo->lastInsertId();
            }

            $insRev = $pdo->prepare('
                INSERT INTO layout_revisions (layout_id, version, data_json, author_id, created_at)
                VALUES (?, ?, ?, ?, ?)
            ');
            $insRev->execute([$layoutId, $nextReleaseVersion, $jsonContent, $userId, $now]);
            $revId = (int)$pdo->lastInsertId();

            $manifest[$docScope . ':' . $scopeKey] = [
                'layout_id' => $layoutId,
                'revision_id' => $revId,
                'version' => $nextReleaseVersion,
                'schema_version' => 3,
            ];
        }

        return $manifest;
    }
}
