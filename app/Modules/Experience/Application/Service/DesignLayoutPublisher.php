<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use PDO;

class DesignLayoutPublisher
{
    public function publishDocuments(
        Connection|PDO|MemoryPdo $pdo,
        string $tenantId,
        string $theme,
        int $userId,
        int $nextReleaseVersion,
        array $documents,
        string $now
    ): array {
        $conn = $pdo instanceof Connection ? $pdo : new Connection($pdo);
        $manifest = [];

        foreach ($documents as $docScope => $docData) {
            $scopeKey = (string)($docData['settings']['page_type'] ?? ($docScope === 'shell' ? 'global' : $docScope));
            $slug = $docScope === 'shell' ? 'shell_global' : 'page_' . $scopeKey;
            $docName = ucfirst($docScope) . ' Layout (' . $scopeKey . ')';
            $jsonContent = json_encode($docData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $layout = (new QueryBuilder($conn))
                ->table('page_layouts')
                ->select('id')
                ->where('tenant_id', $tenantId)
                ->where('slug', $slug)
                ->first();

            if ($layout && isset($layout['id'])) {
                $layoutId = (int)$layout['id'];
                (new QueryBuilder($conn))
                    ->table('page_layouts')
                    ->where('id', $layoutId)
                    ->update([
                        'layout_data' => $jsonContent,
                        'theme' => $theme,
                        'scope' => $docScope,
                        'scope_key' => $scopeKey,
                        'schema_version' => 3,
                        'updated_at' => $now,
                    ]);
            } else {
                $layoutId = (new QueryBuilder($conn))
                    ->table('page_layouts')
                    ->insertGetId([
                        'name' => $docName,
                        'slug' => $slug,
                        'route_pattern' => '/' . $scopeKey,
                        'layout_data' => $jsonContent,
                        'is_active' => 1,
                        'tenant_id' => $tenantId,
                        'theme' => $theme,
                        'scope' => $docScope,
                        'scope_key' => $scopeKey,
                        'schema_version' => 3,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
            }

            $revId = (new QueryBuilder($conn))
                ->table('layout_revisions')
                ->insertGetId([
                    'layout_id' => $layoutId,
                    'version' => $nextReleaseVersion,
                    'data_json' => $jsonContent,
                    'author_id' => $userId,
                    'created_at' => $now,
                ]);

            $manifest[$docScope . ':' . $scopeKey] = [
                'layout_id' => $layoutId,
                'revision_id' => $revId,
                'version' => $nextReleaseVersion,
                'schema_version' => 3,
            ];
            if ($docScope === 'shell') {
                $manifest['shell_revision_id'] = $revId;
            }
        }

        return $manifest;
    }
}
