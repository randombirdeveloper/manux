<?php

declare(strict_types=1);

namespace App\Services;

use App\Infrastructure\Persistence\DatabaseLoreRepository;

final class LoreGraphService
{
    private DatabaseLoreRepository $repository;

    public function __construct(?DatabaseLoreRepository $repository = null)
    {
        $this->repository = $repository ?? (function_exists('app') && app()->has(DatabaseLoreRepository::class) ? app(DatabaseLoreRepository::class) : new DatabaseLoreRepository());
    }

    public function createNode(int $creatorId, array $data, string $tenantId = 'default'): array
    {
        $title = trim((string)($data['title'] ?? ''));
        $slug = trim((string)($data['slug'] ?? ''));

        if ($title === '' || $slug === '') {
            throw new \InvalidArgumentException('validation.required');
        }

        $nodeType = trim((string)($data['node_type'] ?? 'concept'));
        $summary = isset($data['summary']) ? (string)$data['summary'] : null;
        $contentBody = isset($data['content_body']) ? (string)$data['content_body'] : null;
        $animeId = isset($data['anime_id']) ? (int)$data['anime_id'] : null;
        $now = date('Y-m-d H:i:s');

        $nodeId = $this->repository->createNode(
            $tenantId,
            $slug,
            $title,
            $nodeType,
            $summary,
            $contentBody,
            $animeId,
            $creatorId,
            $now
        );

        $this->repository->addRevision(
            $tenantId,
            $nodeId,
            $creatorId,
            $title,
            $contentBody,
            'Initial creation',
            1,
            $now
        );

        return [
            'id' => $nodeId,
            'tenant_id' => $tenantId,
            'slug' => $slug,
            'title' => $title,
            'node_type' => $nodeType,
            'summary' => $summary,
            'content_body' => $contentBody,
            'anime_id' => $animeId,
            'version' => 1,
            'is_locked' => 0,
            'created_at' => $now,
        ];
    }

    public function updateNode(int $nodeId, int $userId, array $data, string $tenantId = 'default'): array
    {
        $node = $this->repository->findNode($nodeId, $tenantId);

        if ($node === null) {
            throw new \InvalidArgumentException('errors.not_found');
        }

        if (!empty($node['is_locked'])) {
            throw new \InvalidArgumentException('lore.node_locked');
        }

        $title = isset($data['title']) ? trim((string)$data['title']) : (string)$node['title'];
        $summary = array_key_exists('summary', $data) ? (string)$data['summary'] : $node['summary'];
        $contentBody = array_key_exists('content_body', $data) ? (string)$data['content_body'] : $node['content_body'];
        $changeSummary = isset($data['change_summary']) ? trim((string)$data['change_summary']) : 'Updated node';
        $newVersion = (int)$node['version'] + 1;
        $now = date('Y-m-d H:i:s');

        $this->repository->updateNode($nodeId, $title, $summary, $contentBody, $newVersion, $tenantId, $now);
        $this->repository->addRevision($tenantId, $nodeId, $userId, $title, $contentBody, $changeSummary, $newVersion, $now);

        return [
            'id' => $nodeId,
            'title' => $title,
            'summary' => $summary,
            'content_body' => $contentBody,
            'version' => $newVersion,
            'updated_at' => $now,
        ];
    }

    public function linkNodes(int $sourceId, int $targetId, string $relationType, array $metadata = [], string $tenantId = 'default'): bool
    {
        $relationType = trim($relationType);
        if ($relationType === '') {
            throw new \InvalidArgumentException('validation.required');
        }

        $now = date('Y-m-d H:i:s');
        $metaJson = !empty($metadata) ? (is_string($encoded = json_encode($metadata, JSON_UNESCAPED_UNICODE)) ? $encoded : null) : null;

        return $this->repository->linkNodes($tenantId, $sourceId, $targetId, $relationType, $metaJson, $now);
    }

    public function getNodeWithGraph(int $nodeId, string $tenantId = 'default'): ?array
    {
        $node = $this->repository->findNode($nodeId, $tenantId);

        if ($node === null) {
            return null;
        }

        $node['outgoing_relations'] = $this->repository->getOutgoingRelations($nodeId, $tenantId);
        $node['incoming_relations'] = $this->repository->getIncomingRelations($nodeId, $tenantId);

        return $node;
    }

    public function getNodeRevisions(int $nodeId, string $tenantId = 'default'): array
    {
        return $this->repository->getRevisions($nodeId, $tenantId);
    }

    public function searchNodes(string $query, ?string $nodeType = null, string $tenantId = 'default', int $limit = 20): array
    {
        return $this->repository->searchNodes($query, $nodeType, $tenantId, $limit);
    }
}
