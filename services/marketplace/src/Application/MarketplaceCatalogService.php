<?php

declare(strict_types=1);

namespace Marketplace\Application;

use InvalidArgumentException;
use Marketplace\Domain\Repository\MarketplaceCatalogRepositoryInterface;
use Marketplace\Infrastructure\Persistence\PdoMarketplaceCatalogRepository;
use Marketplace\Verification\ExtensionVerificationPipeline;
use PDO;

final class MarketplaceCatalogService
{
    private readonly MarketplaceCatalogRepositoryInterface $repository;
    private readonly ?MarketplaceSubmissionWorkflowService $submissionWorkflow;

    public function __construct(
        PDO|MarketplaceCatalogRepositoryInterface $pdoOrRepository,
        private readonly ?ExtensionVerificationPipeline $pipeline = null,
        private readonly string $storageBaseUrl = 'https://marketplace-cdn.manux.org/packages',
        ?MarketplaceSubmissionWorkflowService $submissionWorkflow = null
    ) {
        if ($pdoOrRepository instanceof PDO) {
            $this->repository = new PdoMarketplaceCatalogRepository($pdoOrRepository);
            $this->submissionWorkflow = $submissionWorkflow ?? new MarketplaceSubmissionWorkflowService($pdoOrRepository, $this->pipeline);
        } else {
            $this->repository = $pdoOrRepository;
            $this->submissionWorkflow = $submissionWorkflow;
        }
    }

    public function searchExtensions(array $filters = []): array
    {
        $query = trim((string)($filters['q'] ?? ''));
        $category = trim((string)($filters['category'] ?? ''));
        $limit = max(1, min(100, (int)($filters['limit'] ?? 20)));
        $cursor = (int)($filters['cursor'] ?? 0);

        $rows = $this->repository->searchPublishedExtensions($query, $category, $cursor, $limit);

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        $items = [];
        $nextCursor = null;

        foreach ($rows as $row) {
            $manifest = is_string($row['latest_manifest']) ? json_decode($row['latest_manifest'], true) : [];
            $items[] = [
                'id' => (int)$row['id'],
                'slug' => (string)$row['slug'],
                'name' => (string)$row['name'],
                'description' => (string)$row['description'],
                'category' => (string)$row['category'],
                'publisher' => [
                    'slug' => (string)$row['publisher_slug'],
                    'name' => (string)$row['publisher_name'],
                    'verified' => (bool)$row['publisher_verified'],
                ],
                'latest_version' => $row['latest_version'] !== null ? (string)$row['latest_version'] : null,
                'capabilities' => (array)($manifest['capabilities'] ?? []),
                'contract_version' => (string)($manifest['contractVersion'] ?? '4.0'),
            ];
            $nextCursor = (int)$row['id'];
        }

        return [
            'data' => $items,
            'pagination' => [
                'has_more' => $hasMore,
                'next_cursor' => $hasMore ? $nextCursor : null,
                'limit' => $limit,
            ],
        ];
    }

    public function getExtension(string $slug): ?array
    {
        $row = $this->repository->findActiveExtensionBySlug($slug);
        if (!is_array($row)) {
            return null;
        }

        $versions = $this->repository->findPublishedVersionsByExtensionId((int)$row['id']);
        $latest = $versions[0] ?? null;
        $manifest = is_array($latest) && is_string($latest['manifest']) ? json_decode($latest['manifest'], true) : [];
        $advisories = $this->getAdvisories($slug);

        return [
            'id' => (int)$row['id'],
            'slug' => (string)$row['slug'],
            'name' => (string)$row['name'],
            'description' => (string)$row['description'],
            'category' => (string)$row['category'],
            'repository_url' => (string)$row['repository_url'],
            'publisher' => [
                'slug' => (string)$row['publisher_slug'],
                'name' => (string)$row['publisher_name'],
                'verified' => (bool)$row['publisher_verified'],
            ],
            'latest_version' => is_array($latest) ? (string)$latest['version'] : null,
            'manifest' => $manifest,
            'capabilities' => (array)($manifest['capabilities'] ?? []),
            'versions_count' => count($versions),
            'advisories' => $advisories,
        ];
    }

    public function getExtensionVersions(string $slug): array
    {
        $rows = $this->repository->findPublishedVersionsBySlug($slug);

        $versions = [];
        foreach ($rows as $row) {
            $manifest = is_string($row['manifest']) ? json_decode($row['manifest'], true) : [];
            $versions[] = [
                'version' => (string)$row['version'],
                'commit_sha' => (string)$row['commit_sha'],
                'digest' => (string)$row['digest'],
                'key_id' => (string)$row['key_id'],
                'published_at' => (string)$row['published_at'],
                'contract_version' => (string)($manifest['contractVersion'] ?? '4.0'),
                'capabilities' => (array)($manifest['capabilities'] ?? []),
            ];
        }

        return $versions;
    }

    public function getPackage(string $slug, string $version): ?array
    {
        $row = $this->repository->findPublishedPackage($slug, $version);
        if (!is_array($row)) {
            return null;
        }

        $manifest = is_string($row['manifest']) ? json_decode($row['manifest'], true) : [];
        return [
            'slug' => $slug,
            'version' => $version,
            'name' => (string)$row['ext_name'],
            'manifest' => $manifest,
            'digest' => (string)$row['digest'],
            'key_id' => (string)$row['key_id'],
            'signature' => (string)$row['signature'],
            'artifact_url' => (string)($row['artifact_url'] ?? "{$this->storageBaseUrl}/{$slug}/{$slug}-{$version}.zip"),
            'published_at' => (string)$row['published_at'],
        ];
    }

    public function getAdvisories(?string $extensionSlug = null): array
    {
        return $this->repository->findAdvisories($extensionSlug);
    }

    public function registerExtension(int $publisherId, array $data): array
    {
        $slug = strtolower(trim((string)($data['slug'] ?? '')));
        $name = trim((string)($data['name'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $category = trim((string)($data['category'] ?? 'general'));
        $repoUrl = trim((string)($data['repository_url'] ?? ''));

        if (preg_match('/^[a-z][a-z0-9_-]*$/', $slug) !== 1) {
            throw new InvalidArgumentException('Invalid extension slug format');
        }
        if ($name === '' || $repoUrl === '') {
            throw new InvalidArgumentException('Name and repository URL are required');
        }

        $now = gmdate('Y-m-d H:i:s');
        $id = $this->repository->insertExtension($publisherId, $slug, $name, $description, $category, $repoUrl, $now);

        return ['id' => $id, 'slug' => $slug, 'name' => $name];
    }

    public function submitVersion(int $publisherId, int $userId, string $slug, string $commitSha, array $buildRecipe, string $packageZipPath): array
    {
        return $this->submissionWorkflow->submitVersion($publisherId, $userId, $slug, $commitSha, $buildRecipe, $packageZipPath);
    }

    public function approveSubmission(int $submissionId, int $reviewerId): array
    {
        return $this->submissionWorkflow->approveSubmission($submissionId, $reviewerId);
    }

    public function rejectSubmission(int $submissionId, int $reviewerId, string $reason): array
    {
        return $this->submissionWorkflow->rejectSubmission($submissionId, $reviewerId, $reason);
    }

    public function yankVersion(int $versionId, int $actorId, string $reason): array
    {
        return $this->submissionWorkflow->yankVersion($versionId, $actorId, $reason);
    }
}
