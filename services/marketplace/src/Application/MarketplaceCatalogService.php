<?php

declare(strict_types=1);

namespace Marketplace\Application;

use PDO;
use Marketplace\Verification\ExtensionVerificationPipeline;
use InvalidArgumentException;
use RuntimeException;

final class MarketplaceCatalogService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ?ExtensionVerificationPipeline $pipeline = null,
        private readonly string $storageBaseUrl = 'https://marketplace-cdn.manux.org/packages'
    ) {
    }

    public function searchExtensions(array $filters = []): array
    {
        $query = trim((string)($filters['q'] ?? ''));
        $category = trim((string)($filters['category'] ?? ''));
        $limit = max(1, min(100, (int)($filters['limit'] ?? 20)));
        $cursor = (int)($filters['cursor'] ?? 0);

        $sql = '
            SELECT e.*, p.name as publisher_name, p.slug as publisher_slug, p.is_verified as publisher_verified,
                   ev.version as latest_version, ev.digest as latest_digest, ev.manifest as latest_manifest
            FROM extensions e
            JOIN publisher_organizations p ON p.id = e.publisher_id
            LEFT JOIN extension_versions ev ON ev.extension_id = e.id AND ev.status = "published"
            WHERE e.status = "active" AND e.visibility = "public"
        ';
        $params = [];

        if ($query !== '') {
            $sql .= ' AND (e.name LIKE :q OR e.description LIKE :q OR e.slug LIKE :q)';
            $params['q'] = "%{$query}%";
        }

        if ($category !== '') {
            $sql .= ' AND e.category = :category';
            $params['category'] = $category;
        }

        if ($cursor > 0) {
            $sql .= ' AND e.id < :cursor';
            $params['cursor'] = $cursor;
        }

        $sql .= ' ORDER BY e.id DESC LIMIT ' . ($limit + 1);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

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
        $stmt = $this->pdo->prepare('
            SELECT e.*, p.name as publisher_name, p.slug as publisher_slug, p.is_verified as publisher_verified
            FROM extensions e
            JOIN publisher_organizations p ON p.id = e.publisher_id
            WHERE e.slug = :slug AND e.status = "active"
            LIMIT 1
        ');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        $vStmt = $this->pdo->prepare('
            SELECT * FROM extension_versions
            WHERE extension_id = :ext_id AND status = "published"
            ORDER BY id DESC
        ');
        $vStmt->execute(['ext_id' => $row['id']]);
        $versions = $vStmt->fetchAll();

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
        $stmt = $this->pdo->prepare('
            SELECT ev.*, e.slug as ext_slug
            FROM extension_versions ev
            JOIN extensions e ON e.id = ev.extension_id
            WHERE e.slug = :slug AND ev.status = "published"
            ORDER BY ev.id DESC
        ');
        $stmt->execute(['slug' => $slug]);
        $rows = $stmt->fetchAll();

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
        $stmt = $this->pdo->prepare('
            SELECT ev.*, e.slug as ext_slug, e.name as ext_name
            FROM extension_versions ev
            JOIN extensions e ON e.id = ev.extension_id
            WHERE e.slug = :slug AND ev.version = :version AND ev.status = "published"
            LIMIT 1
        ');
        $stmt->execute(['slug' => $slug, 'version' => $version]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        $manifest = is_string($row['manifest']) ? json_decode($row['manifest'], true) : [];
        $artifactUrl = (string)($row['artifact_url'] ?? "{$this->storageBaseUrl}/{$slug}/{$slug}-{$version}.zip");

        return [
            'slug' => $slug,
            'version' => $version,
            'name' => (string)$row['ext_name'],
            'manifest' => $manifest,
            'digest' => (string)$row['digest'],
            'key_id' => (string)$row['key_id'],
            'signature' => (string)$row['signature'],
            'artifact_url' => $artifactUrl,
            'published_at' => (string)$row['published_at'],
        ];
    }

    public function getAdvisories(?string $extensionSlug = null): array
    {
        $sql = '
            SELECT a.*, e.slug as extension_slug, e.name as extension_name
            FROM security_advisories a
            JOIN extensions e ON e.id = a.extension_id
        ';
        $params = [];

        if ($extensionSlug !== null && $extensionSlug !== '') {
            $sql .= ' WHERE e.slug = :slug';
            $params['slug'] = $extensionSlug;
        }

        $sql .= ' ORDER BY a.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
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
        $stmt = $this->pdo->prepare('
            INSERT INTO extensions (slug, publisher_id, name, description, category, repository_url, visibility, status, created_at, updated_at)
            VALUES (:slug, :pub_id, :name, :description, :category, :repo, "public", "active", :created_at, :updated_at)
        ');
        $stmt->execute([
            'slug' => $slug,
            'pub_id' => $publisherId,
            'name' => $name,
            'description' => $description,
            'category' => $category,
            'repo' => $repoUrl,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'id' => (int)$this->pdo->lastInsertId(),
            'slug' => $slug,
            'name' => $name,
        ];
    }

    public function submitVersion(int $publisherId, int $userId, string $slug, string $commitSha, array $buildRecipe, string $packageZipPath): array
    {
        $extStmt = $this->pdo->prepare('SELECT * FROM extensions WHERE slug = :slug AND publisher_id = :pub_id LIMIT 1');
        $extStmt->execute(['slug' => $slug, 'pub_id' => $publisherId]);
        $extension = $extStmt->fetch();

        if (!is_array($extension)) {
            throw new InvalidArgumentException('Extension not found or permission denied');
        }

        $pipeline = $this->pipeline ?? new ExtensionVerificationPipeline();
        $result = $pipeline->runPipeline($packageZipPath, $buildRecipe);

        $now = gmdate('Y-m-d H:i:s');
        $manifest = (array)($result['manifest'] ?? []);
        $version = (string)($manifest['version'] ?? '1.0.0');

        $vStmt = $this->pdo->prepare('
            INSERT INTO extension_versions (extension_id, version, manifest, commit_sha, digest, key_id, signature, status, created_at, updated_at)
            VALUES (:ext_id, :version, :manifest, :sha, :digest, "manux-official-2026", :sig, :status, :created_at, :updated_at)
        ');
        $vStmt->execute([
            'ext_id' => $extension['id'],
            'version' => $version,
            'manifest' => json_encode($manifest),
            'sha' => $commitSha,
            'digest' => $result['digest'],
            'sig' => $result['signature'],
            'status' => $result['status'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $versionId = (int)$this->pdo->lastInsertId();

        $subStmt = $this->pdo->prepare('
            INSERT INTO submissions (extension_version_id, submitter_id, build_recipe, status, created_at, updated_at)
            VALUES (:ver_id, :user_id, :recipe, :status, :created_at, :updated_at)
        ');
        $subStmt->execute([
            'ver_id' => $versionId,
            'user_id' => $userId,
            'recipe' => json_encode($buildRecipe),
            'status' => $result['status'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $submissionId = (int)$this->pdo->lastInsertId();

        foreach ((array)($result['checks'] ?? []) as $check) {
            $chkStmt = $this->pdo->prepare('
                INSERT INTO submission_checks (submission_id, check_name, status, error_code, details, created_at)
                VALUES (:sub_id, :name, :status, :code, :details, :created_at)
            ');
            $chkStmt->execute([
                'sub_id' => $submissionId,
                'name' => (string)($check['name'] ?? ''),
                'status' => (string)($check['status'] ?? 'passed'),
                'code' => $check['error_code'] ?? null,
                'details' => json_encode($check['details'] ?? []),
                'created_at' => $now,
            ]);
        }

        return [
            'submission_id' => $submissionId,
            'version_id' => $versionId,
            'status' => $result['status'],
            'passed' => $result['passed'],
            'checks' => $result['checks'],
        ];
    }

    public function approveSubmission(int $submissionId, int $reviewerId): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $subStmt = $this->pdo->prepare('SELECT * FROM submissions WHERE id = :id LIMIT 1');
        $subStmt->execute(['id' => $submissionId]);
        $sub = $subStmt->fetch();

        if (!is_array($sub)) {
            throw new InvalidArgumentException('Submission not found');
        }

        $this->pdo->prepare('UPDATE submissions SET status = "approved", updated_at = :now WHERE id = :id')
            ->execute(['now' => $now, 'id' => $submissionId]);

        $this->pdo->prepare('UPDATE extension_versions SET status = "published", published_at = :now, updated_at = :now WHERE id = :id')
            ->execute(['now' => $now, 'id' => $sub['extension_version_id']]);

        $this->pdo->prepare('
            INSERT INTO review_events (submission_id, reviewer_id, action, notes, created_at)
            VALUES (:sub_id, :rev_id, "approve", "Approved for release", :created_at)
        ')->execute(['sub_id' => $submissionId, 'rev_id' => $reviewerId, 'created_at' => $now]);

        return ['status' => 'approved', 'published_at' => $now];
    }

    public function rejectSubmission(int $submissionId, int $reviewerId, string $reason): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $subStmt = $this->pdo->prepare('SELECT * FROM submissions WHERE id = :id LIMIT 1');
        $subStmt->execute(['id' => $submissionId]);
        $sub = $subStmt->fetch();

        if (!is_array($sub)) {
            throw new InvalidArgumentException('Submission not found');
        }

        $this->pdo->prepare('UPDATE submissions SET status = "rejected", updated_at = :now WHERE id = :id')
            ->execute(['now' => $now, 'id' => $submissionId]);

        $this->pdo->prepare('UPDATE extension_versions SET status = "rejected", updated_at = :now WHERE id = :id')
            ->execute(['now' => $now, 'id' => $sub['extension_version_id']]);

        $this->pdo->prepare('
            INSERT INTO review_events (submission_id, reviewer_id, action, notes, created_at)
            VALUES (:sub_id, :rev_id, "reject", :reason, :created_at)
        ')->execute(['sub_id' => $submissionId, 'rev_id' => $reviewerId, 'reason' => $reason, 'created_at' => $now]);

        return ['status' => 'rejected', 'reason' => $reason];
    }

    public function yankVersion(int $versionId, int $actorId, string $reason): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            UPDATE extension_versions
            SET status = "yanked", yank_reason = :reason, updated_at = :now
            WHERE id = :id
        ');
        $stmt->execute(['reason' => $reason, 'now' => $now, 'id' => $versionId]);

        return ['status' => 'yanked', 'reason' => $reason];
    }
}
