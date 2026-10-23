<?php

declare(strict_types=1);

namespace Marketplace\Application;

use InvalidArgumentException;
use Marketplace\Domain\Enums\ExtensionVersionStatus;
use Marketplace\Verification\ExtensionVerificationPipeline;
use PDO;

final class MarketplaceSubmissionWorkflowService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ?ExtensionVerificationPipeline $pipeline = null
    ) {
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

        $this->pdo->prepare('UPDATE submissions SET status = :status, updated_at = :now WHERE id = :id')
            ->execute([
                'status' => ExtensionVersionStatus::APPROVED->value,
                'now' => $now,
                'id' => $submissionId,
            ]);

        $this->pdo->prepare('UPDATE extension_versions SET status = :status, published_at = :now, updated_at = :now WHERE id = :id')
            ->execute([
                'status' => ExtensionVersionStatus::PUBLISHED->value,
                'now' => $now,
                'id' => $sub['extension_version_id'],
            ]);

        $this->pdo->prepare('
            INSERT INTO review_events (submission_id, reviewer_id, action, notes, created_at)
            VALUES (:sub_id, :rev_id, "approve", "Approved for release", :created_at)
        ')->execute(['sub_id' => $submissionId, 'rev_id' => $reviewerId, 'created_at' => $now]);

        return ['status' => ExtensionVersionStatus::APPROVED->value, 'published_at' => $now];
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

        $this->pdo->prepare('UPDATE submissions SET status = :status, updated_at = :now WHERE id = :id')
            ->execute([
                'status' => ExtensionVersionStatus::REJECTED->value,
                'now' => $now,
                'id' => $submissionId,
            ]);

        $this->pdo->prepare('UPDATE extension_versions SET status = :status, updated_at = :now WHERE id = :id')
            ->execute([
                'status' => ExtensionVersionStatus::REJECTED->value,
                'now' => $now,
                'id' => $sub['extension_version_id'],
            ]);

        $this->pdo->prepare('
            INSERT INTO review_events (submission_id, reviewer_id, action, notes, created_at)
            VALUES (:sub_id, :rev_id, "reject", :reason, :created_at)
        ')->execute(['sub_id' => $submissionId, 'rev_id' => $reviewerId, 'reason' => $reason, 'created_at' => $now]);

        return ['status' => ExtensionVersionStatus::REJECTED->value, 'reason' => $reason];
    }

    public function yankVersion(int $versionId, int $actorId, string $reason): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            UPDATE extension_versions
            SET status = :status, yank_reason = :reason, updated_at = :now
            WHERE id = :id
        ');
        $stmt->execute([
            'status' => ExtensionVersionStatus::YANKED->value,
            'reason' => $reason,
            'now' => $now,
            'id' => $versionId,
        ]);

        return ['status' => ExtensionVersionStatus::YANKED->value, 'reason' => $reason];
    }
}
