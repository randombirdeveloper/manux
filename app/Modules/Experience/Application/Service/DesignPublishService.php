<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Auth\RbacEngine;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Exceptions\ForbiddenException;
use App\Exceptions\HttpException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Domain\Model\LayoutDocumentV3;
use App\Shared\Application\Outbox\OutboxWriterInterface;
use App\View\Theme\HeaderConfig;
use PDO;
use Throwable;

class DesignPublishService
{
    private EntityManager $em;
    private DesignDraftService $draftService;
    private ?RbacEngine $rbac;
    private ?OutboxWriterInterface $outbox;
    private DesignLayoutPublisher $layoutPublisher;
    private DesignResourcePublisher $resourcePublisher;

    public function __construct(
        ?EntityManager $em = null,
        ?DesignDraftService $draftService = null,
        ?RbacEngine $rbac = null,
        ?OutboxWriterInterface $outbox = null,
        ?DesignLayoutPublisher $layoutPublisher = null,
        ?DesignResourcePublisher $resourcePublisher = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class) ? app(EntityManager::class) : new EntityManager(new Connection()));
        $this->draftService = $draftService ?? new DesignDraftService($this->em);
        $this->rbac = $rbac ?? (function_exists('app') && app()->has(RbacEngine::class) ? app(RbacEngine::class) : null);
        $this->outbox = $outbox ?? (function_exists('app') && app()->has(OutboxWriterInterface::class) ? app(OutboxWriterInterface::class) : null);
        $this->layoutPublisher = $layoutPublisher ?? new DesignLayoutPublisher();
        $this->resourcePublisher = $resourcePublisher ?? new DesignResourcePublisher();
    }

    public function publish(int $draftId, int $userId, ?string $idempotencyKey = null, ?string $note = null): array
    {
        $conn = $this->em->getConnection();
        $draft = $this->draftService->getDraftById($draftId, $userId);
        if (!$draft) {
            throw new NotFoundException(function_exists('__') ? (string)__('builder.draft_not_found', [], 'Yayınlanacak taslak bulunamadı.') : 'Yayınlanacak taslak bulunamadı.');
        }

        $this->validatePermissions($draft, $userId, $conn);
        $this->validateDocuments($draft['documents'] ?? []);

        $conn->beginTransaction();
        try {
            $duplicate = $this->checkIdempotency($conn, (string)$draft['tenant_id'], (string)$draft['theme'], $idempotencyKey);
            if ($duplicate !== null) {
                $conn->rollBack();
                return $duplicate;
            }

            $result = $this->executePublish($conn, $draft, $draftId, $userId, $idempotencyKey, $note);
            $conn->commit();
            $this->dispatchOutbox($draft, $result['release_id'], $result['release_version'], $userId, $result['published_at']);
            $this->invalidateCaches((string)$draft['theme']);

            return $result;
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    private function invalidateCaches(string $theme): void
    {
        if (class_exists(\App\Cache\HybridCacheManager::class) && function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)) {
            try {
                app(\App\Cache\HybridCacheManager::class)->invalidateTags(['layout', 'layout:' . $theme, 'navigation', 'categories', 'settings']);
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
        HeaderConfig::reset();
    }

    private function validatePermissions(array $draft, int $userId, Connection|PDO|MemoryPdo $conn): void
    {
        $userRoleId = $this->getUserRoleId($userId, $conn);
        if ($this->rbac !== null) {
            $hasRootOrAdmin = $this->rbac->roleHasPermission($userRoleId, \App\Domain\Enums\SystemCapability::ROOT)
                || $this->rbac->roleHasPermission($userRoleId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS);
            if ($hasRootOrAdmin) {
                return;
            }

            if (!$this->rbac->roleHasPermission($userRoleId, \App\Domain\Enums\SystemCapability::MANAGE_THEMES) ||
                !$this->rbac->roleHasPermission($userRoleId, \App\Domain\Enums\SystemCapability::PAGEBUILDER_PUBLISH)) {
                throw new ForbiddenException((string)__('builder.publish_no_permission_title'));
            }

            if (!empty($draft['category_mutations']) || !empty($draft['resource_mutations']['category'])) {
                if (!$this->rbac->roleHasPermission($userRoleId, \App\Domain\Enums\SystemCapability::CATEGORY_EDIT)) {
                    throw new ForbiddenException((string)__('builder.category_publish_forbidden'));
                }
            }
        }
    }

    private function validateDocuments(array $documents): void
    {
        if (empty($documents)) {
            $msg = function_exists('__') ? (string)__('builder.no_documents_to_publish', [], 'Yayınlanacak geçerli bir tasarım belgesi bulunamadı.') : 'Yayınlanacak geçerli bir tasarım belgesi bulunamadı.';
            throw new ValidationException(['documents' => [$msg]]);
        }

        foreach ($documents as $docData) {
            $validation = LayoutDocumentV3::validate($docData);
            if (!$validation['valid']) {
                throw new ValidationException(['documents' => $validation['errors']]);
            }
        }
    }

    private function checkIdempotency(Connection $conn, string $tenantId, string $theme, ?string $idempotencyKey): ?array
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

    private function executePublish(
        Connection $conn,
        array $draft,
        int $draftId,
        int $userId,
        ?string $idempotencyKey,
        ?string $note
    ): array {
        $tenantId = (string)$draft['tenant_id'];
        $theme = (string)$draft['theme'];
        $baseVersion = (int)$draft['base_release_version'];
        $documents = $draft['documents'] ?? [];
        $resourceMutations = $draft['resource_mutations'] ?? [];
        $categoryMutations = $draft['category_mutations'] ?? [];

        if (!empty($categoryMutations) && !isset($resourceMutations['category'])) {
            $resourceMutations['category'] = ['categories' => $categoryMutations];
        }

        $nextReleaseVersion = $this->resolveNextVersion($conn, $tenantId, $theme, $baseVersion);
        $now = date('Y-m-d H:i:s');
        $manifest = $this->layoutPublisher->publishDocuments($conn, $tenantId, $theme, $userId, $nextReleaseVersion, $documents, $now);

        $resResult = $this->resourcePublisher->apply($conn->getPdo(), $tenantId, $theme, $userId, $resourceMutations);
        $snapshots = $resResult['snapshots'] ?? [];

        $catTreeVersion = $this->getCurrentCategoryTreeVersion($conn, $tenantId);

        $releaseId = $this->recordRelease(
            $conn,
            $tenantId,
            $theme,
            $nextReleaseVersion,
            $userId,
            $manifest,
            $catTreeVersion,
            $idempotencyKey,
            $note,
            $resourceMutations,
            $snapshots,
            $now
        );

        (new QueryBuilder($conn))->table('forum_design_state')->where('tenant_id', $tenantId)->where('theme', $theme)->update([
            'active_release_version' => $nextReleaseVersion, 'active_release_id' => $releaseId, 'updated_at' => $now,
        ]);

        (new QueryBuilder($conn))->table('forum_design_drafts')->where('id', $draftId)->update([
            'base_release_version' => $nextReleaseVersion, 'category_mutations_json' => null, 'resource_mutations_json' => null, 'updated_at' => $now,
        ]);

        return [
            'release_id' => $releaseId, 'release_version' => $nextReleaseVersion, 'category_tree_version' => $catTreeVersion,
            'published_at' => $now, 'manifest' => $manifest, 'resource_mutations' => $resourceMutations,
            'message' => function_exists('__') ? (string)__('builder.publish_success_title', [], 'Tasarım başarıyla yayınlandı.') : 'Tasarım başarıyla yayınlandı.',
        ];
    }

    private function resolveNextVersion(Connection $conn, string $tenantId, string $theme, int $baseVersion): int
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

    private function getCurrentCategoryTreeVersion(Connection $conn, string $tenantId): int
    {
        $state = (new QueryBuilder($conn))->table('category_tree_state')->select('tree_version')->where('tenant_id', $tenantId)->first();
        return (int)($state['tree_version'] ?? 1);
    }

    private function recordRelease(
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

    private function dispatchOutbox(array $draft, int $releaseId, int $nextReleaseVersion, int $userId, string $now): void
    {
        if ($this->outbox === null) {
            return;
        }

        try {
            $this->outbox->write('forum.design.published', [
                'tenant_id' => (string)$draft['tenant_id'],
                'theme' => (string)$draft['theme'],
                'release_id' => $releaseId,
                'release_version' => $nextReleaseVersion,
                'publisher_id' => $userId,
                'published_at' => $now,
            ]);
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    private function getUserRoleId(int $userId, Connection|PDO|MemoryPdo $conn): int
    {
        $c = $conn instanceof Connection ? $conn : new Connection($conn);
        $user = (new QueryBuilder($c))
            ->table('users')
            ->select('role_id')
            ->where('id', $userId)
            ->first();
        return (int)($user['role_id'] ?? 0);
    }
}
