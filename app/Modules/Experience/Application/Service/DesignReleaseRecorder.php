<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use App\Exceptions\HttpException;

final class DesignReleaseRecorder
{
    public function checkIdempotency(Connection $conn, string $tenantId, string $theme, ?string $idempotencyKey): ?array
    {
        if (empty($idempotencyKey)) {
            return null;
        }

        $existing = (new QueryBuilder($conn))
            ->table('forum_design_releases')
            ->select('id', 'release_version')
            ->where('tenant_id', $tenantId)
            ->where('theme', $theme)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        return $existing ? [
            'release_id' => (int)$existing['id'],
            'release_version' => (int)$existing['release_version'],
            'is_duplicate' => true,
            'message' => 'Yayın daha önce işlenmişti (idempotent).',
        ] : null;
    }

    public function resolveNextVersion(Connection $conn, string $tenantId, string $theme, int $baseVersion): int
    {
        $state = (new QueryBuilder($conn))->table('forum_design_state')
            ->select('active_release_version')->where('tenant_id', $tenantId)->where('theme', $theme)->lockForUpdate()->first();

        if (!$state) {
            $now = date('Y-m-d H:i:s');
            (new QueryBuilder($conn))->table('forum_design_state')->insert([
                'tenant_id' => $tenantId, 'theme' => $theme, 'active_release_version' => 1, 'active_release_id' => 0, 'updated_at' => $now,
            ]);
            $currentActiveVer = 1;
        } else {
            $currentActiveVer = (int)$state['active_release_version'];
        }

        if ($baseVersion < $currentActiveVer) {
            $conflictMsg = function_exists('__')
                ? (string)__('builder.publish_outdated_conflict', ['base' => $baseVersion, 'active' => $currentActiveVer], "Yayın çakışması: Taslak temel sürümü ({$baseVersion}), mevcut aktif sürümden ({$currentActiveVer}) eskidir. Lütfen taslağınızı güncelleyip tekrar deneyin.")
                : "Yayın çakışması: Taslak temel sürümü ({$baseVersion}), mevcut aktif sürümden ({$currentActiveVer}) eskidir. Lütfen taslağınızı güncelleyip tekrar deneyin.";
            throw new HttpException(409, $conflictMsg, 409);
        }

        return $currentActiveVer + 1;
    }

    public function getCurrentCategoryTreeVersion(Connection $conn, string $tenantId): int
    {
        $state = (new QueryBuilder($conn))->table('category_tree_state')->select('tree_version')->where('tenant_id', $tenantId)->first();
        return (int)($state['tree_version'] ?? 1);
    }

    public function recordRelease(
        Connection $conn,
        string $tenantId,
        string $theme,
        int $nextReleaseVersion,
        int $userId,
        array $manifest,
        int $catTreeVersion,
        ?string $idempotencyKey,
        ?string $note,
        array $resourceMutations,
        array $snapshots,
        string $now
    ): int {
        return (int)(new QueryBuilder($conn))->table('forum_design_releases')->insertGetId([
            'tenant_id' => $tenantId, 'theme' => $theme, 'release_version' => $nextReleaseVersion, 'publisher_id' => $userId,
            'manifest_json' => json_encode($manifest, JSON_UNESCAPED_UNICODE), 'category_tree_version' => $catTreeVersion,
            'idempotency_key' => $idempotencyKey, 'note' => $note,
            'resource_mutations_json' => !empty($resourceMutations) ? json_encode($resourceMutations, JSON_UNESCAPED_UNICODE) : null,
            'rollback_snapshot_json' => !empty($snapshots) ? json_encode($snapshots, JSON_UNESCAPED_UNICODE) : null,
            'published_at' => $now,
        ]);
    }

    public function finalizeReleaseState(
        Connection $conn,
        string $tenantId,
        string $theme,
        int $draftId,
        int $nextReleaseVersion,
        int $releaseId,
        string $now
    ): void {
        (new QueryBuilder($conn))->table('forum_design_state')->where('tenant_id', $tenantId)->where('theme', $theme)->update([
            'active_release_version' => $nextReleaseVersion, 'active_release_id' => $releaseId, 'updated_at' => $now,
        ]);

        (new QueryBuilder($conn))->table('forum_design_drafts')->where('id', $draftId)->update([
            'base_release_version' => $nextReleaseVersion, 'category_mutations_json' => null, 'resource_mutations_json' => null, 'updated_at' => $now,
        ]);
    }
}
