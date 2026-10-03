<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;

final class DatabaseLoreRepository
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function createNode(
        string $tenantId,
        string $slug,
        string $title,
        string $nodeType,
        ?string $summary,
        ?string $contentBody,
        ?int $animeId,
        int $creatorId,
        string $createdAt
    ): int {
        $id = (new QueryBuilder($this->connection))
            ->table('lore_nodes')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'slug' => $slug,
                'title' => $title,
                'node_type' => $nodeType,
                'summary' => $summary,
                'content_body' => $contentBody,
                'anime_id' => $animeId,
                'creator_id' => $creatorId,
                'version' => 1,
                'is_locked' => 0,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

        return (int)$id;
    }

    public function addRevision(
        string $tenantId,
        int $nodeId,
        int $userId,
        string $title,
        ?string $contentBody,
        string $changeSummary,
        int $version,
        string $createdAt
    ): int {
        $id = (new QueryBuilder($this->connection))
            ->table('lore_node_revisions')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'node_id' => $nodeId,
                'user_id' => $userId,
                'title' => $title,
                'content_body' => $contentBody,
                'change_summary' => $changeSummary,
                'version' => $version,
                'created_at' => $createdAt,
            ]);

        return (int)$id;
    }

    public function findNode(int $id, string $tenantId): ?array
    {
        $row = (new QueryBuilder($this->connection))
            ->table('lore_nodes')
            ->where('id', '=', $id)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function updateNode(
        int $nodeId,
        string $title,
        ?string $summary,
        ?string $contentBody,
        int $version,
        string $tenantId,
        string $updatedAt
    ): bool {
        return (new QueryBuilder($this->connection))
            ->table('lore_nodes')
            ->where('id', '=', $nodeId)
            ->where('tenant_id', '=', $tenantId)
            ->update([
                'title' => $title,
                'summary' => $summary,
                'content_body' => $contentBody,
                'version' => $version,
                'updated_at' => $updatedAt,
            ]) >= 0;
    }

    public function linkNodes(
        string $tenantId,
        int $sourceId,
        int $targetId,
        string $relationType,
        ?string $metadataJson,
        string $createdAt
    ): bool {
        return (new QueryBuilder($this->connection))
            ->table('lore_relations')
            ->insert([
                'tenant_id' => $tenantId,
                'source_node_id' => $sourceId,
                'target_node_id' => $targetId,
                'relation_type' => $relationType,
                'metadata_json' => $metadataJson,
                'created_at' => $createdAt,
            ]);
    }

    public function getOutgoingRelations(int $nodeId, string $tenantId): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('lore_relations', 'r')
            ->join('lore_nodes', 'r.target_node_id', '=', 'n.id', 'n')
            ->select(
                'r.id as relation_id',
                'r.relation_type',
                'r.metadata_json',
                'n.id as target_node_id',
                'n.title as target_title',
                'n.slug as target_slug',
                'n.node_type as target_type'
            )
            ->where('r.source_node_id', '=', $nodeId)
            ->where('r.tenant_id', '=', $tenantId)
            ->get();

        return is_array($rows) ? $rows : [];
    }

    public function getIncomingRelations(int $nodeId, string $tenantId): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('lore_relations', 'r')
            ->join('lore_nodes', 'r.source_node_id', '=', 'n.id', 'n')
            ->select(
                'r.id as relation_id',
                'r.relation_type',
                'r.metadata_json',
                'n.id as source_node_id',
                'n.title as source_title',
                'n.slug as source_slug',
                'n.node_type as source_type'
            )
            ->where('r.target_node_id', '=', $nodeId)
            ->where('r.tenant_id', '=', $tenantId)
            ->get();

        return is_array($rows) ? $rows : [];
    }

    public function getRevisions(int $nodeId, string $tenantId): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('lore_node_revisions')
            ->where('node_id', '=', $nodeId)
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('version', 'desc')
            ->get();

        return is_array($rows) ? $rows : [];
    }

    public function searchNodes(string $query, ?string $nodeType, string $tenantId, int $limit): array
    {
        $builder = (new QueryBuilder($this->connection))
            ->table('lore_nodes')
            ->select('id', 'slug', 'title', 'node_type', 'summary', 'version', 'updated_at')
            ->where('tenant_id', '=', $tenantId);

        if ($nodeType !== null && $nodeType !== '') {
            $builder->where('node_type', '=', $nodeType);
        }

        $wildcard = '%' . $query . '%';
        $builder->where(function (QueryBuilder $sub) use ($wildcard) {
            $sub->where('title', 'LIKE', $wildcard)
                ->orWhere('summary', 'LIKE', $wildcard);
        });

        $rows = $builder->orderBy('updated_at', 'desc')
            ->limit($limit)
            ->get();

        return is_array($rows) ? $rows : [];
    }
}
