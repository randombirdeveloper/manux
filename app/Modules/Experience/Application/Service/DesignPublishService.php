<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Auth\RbacEngine;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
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
        $pdo = $this->em->getConnection()->getPdo();
        $draft = $this->draftService->getDraftById($draftId, $userId);
        if (!$draft) {
            throw new NotFoundException(function_exists('__') ? (string)__('builder.draft_not_found', [], 'Yayınlanacak taslak bulunamadı.') : 'Yayınlanacak taslak bulunamadı.');
        }

        $this->validatePermissions($draft, $userId, $pdo);
        $this->validateDocuments($draft['documents'] ?? []);

        $pdo->beginTransaction();
        try {
            $duplicate = $this->checkIdempotency($pdo, (string)$draft['tenant_id'], (string)$draft['theme'], $idempotencyKey);
            if ($duplicate !== null) {
                $pdo->rollBack();
                return $duplicate;
            }

            $result = $this->executePublish($pdo, $draft, $draftId, $userId, $idempotencyKey, $note);
            $pdo->commit();
            $this->dispatchOutbox($draft, $result['release_id'], $result['release_version'], $userId, $result['published_at']);
            $this->invalidateCaches((string)$draft['theme']);

            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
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

    private function validatePermissions(array $draft, int $userId, PDO|MemoryPdo $pdo): void
    {
        if ($userId === 1) {
            return;
        }
        $session = $_SESSION ?? [];
        if (!empty($session['is_admin']) || !empty($session['user']['is_admin']) || (($session['role'] ?? ($session['user']['role'] ?? '')) === 'admin')) {
            return;
        }
        $userRoleId = $this->getUserRoleId($userId, $pdo);
        if ($userRoleId === 1 || $this->rbac === null) {
            return;
        }

        if (!$this->rbac->roleHasPermission($userRoleId, 'theme.customize') ||
            !$this->rbac->roleHasPermission($userRoleId, 'theme.pagebuilder.publish')) {
            throw new ForbiddenException(function_exists('__') ? (string)__('builder.publish_no_permission_title', [], 'Bu tasarımı yayınlama yetkiniz bulunmamaktadır.') : 'Bu tasarımı yayınlama yetkiniz bulunmamaktadır.');
        }

        if (!empty($draft['category_mutations']) || !empty($draft['resource_mutations']['category'])) {
            if (!$this->rbac->roleHasPermission($userRoleId, 'category.edit')) {
                throw new ForbiddenException(function_exists('__') ? (string)__('builder.category_publish_forbidden', [], 'Kategori hiyerarşisini yayınlama yetkiniz bulunmamaktadır.') : 'Kategori hiyerarşisini yayınlama yetkiniz bulunmamaktadır.');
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

    private function checkIdempotency(PDO|MemoryPdo $pdo, string $tenantId, string $theme, ?string $idempotencyKey): ?array
    {
        if (empty($idempotencyKey)) {
            return null;
        }

        $stmt = $pdo->prepare('SELECT id, release_version FROM forum_design_releases WHERE tenant_id = ? AND theme = ? AND idempotency_key = ? LIMIT 1');
        $stmt->execute([$tenantId, $theme, $idempotencyKey]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        return $existing ? [
            'release_id' => (int)$existing['id'],
            'release_version' => (int)$existing['release_version'],
            'is_duplicate' => true,
            'message' => 'Yayın daha önce işlenmişti (idempotent).',
        ] : null;
    }

    private function executePublish(
        PDO|MemoryPdo $pdo, array $draft, int $draftId, int $userId,
        ?string $idempotencyKey, ?string $note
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

        $nextReleaseVersion = $this->resolveNextVersion($pdo, $tenantId, $theme, $baseVersion);
        $now = date('Y-m-d H:i:s');
        $manifest = $this->layoutPublisher->publishDocuments($pdo, $tenantId, $theme, $userId, $nextReleaseVersion, $documents, $now);

        $resResult = $this->resourcePublisher->apply($pdo, $tenantId, $theme, $userId, $resourceMutations);
        $snapshots = $resResult['snapshots'] ?? [];

        $catTreeVersion = $this->getCurrentCategoryTreeVersion($pdo, $tenantId);

        $releaseId = $this->recordRelease(
            $pdo, $tenantId, $theme, $nextReleaseVersion, $userId,
            $manifest, $catTreeVersion, $idempotencyKey, $note,
            $resourceMutations, $snapshots, $now
        );

        $updState = $pdo->prepare('UPDATE forum_design_state SET active_release_version = ?, active_release_id = ?, updated_at = ? WHERE tenant_id = ? AND theme = ?');
        $updState->execute([$nextReleaseVersion, $releaseId, $now, $tenantId, $theme]);

        $updDraft = $pdo->prepare('UPDATE forum_design_drafts SET base_release_version = ?, category_mutations_json = NULL, resource_mutations_json = NULL, updated_at = ? WHERE id = ?');
        $updDraft->execute([$nextReleaseVersion, $now, $draftId]);

        return [
            'release_id' => $releaseId,
            'release_version' => $nextReleaseVersion,
            'category_tree_version' => $catTreeVersion,
            'published_at' => $now,
            'manifest' => $manifest,
            'resource_mutations' => $resourceMutations,
            'message' => function_exists('__') ? (string)__('builder.publish_success_title', [], 'Tasarım başarıyla yayınlandı.') : 'Tasarım başarıyla yayınlandı.',
        ];
    }

    private function resolveNextVersion(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $baseVersion): int
    {
        $forUpdate = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite' ? ' FOR UPDATE' : '';
        $stateStmt = $pdo->prepare("SELECT active_release_version FROM forum_design_state WHERE tenant_id = ? AND theme = ?{$forUpdate}");
        $stateStmt->execute([$tenantId, $theme]);
        $currentActiveVer = $stateStmt->fetchColumn();

        if ($currentActiveVer === false) {
            $initIns = $pdo->prepare('INSERT INTO forum_design_state (tenant_id, theme, active_release_version, active_release_id, updated_at) VALUES (?, ?, 1, 0, ?)');
            $now = date('Y-m-d H:i:s');
            $initIns->execute([$tenantId, $theme, $now]);
            $currentActiveVer = 1;
        } else {
            $currentActiveVer = (int)$currentActiveVer;
        }

        if ($baseVersion < $currentActiveVer) {
            $conflictMsg = function_exists('__')
                ? (string)__('builder.publish_outdated_conflict', ['base' => $baseVersion, 'active' => $currentActiveVer], "Yayın çakışması: Taslak temel sürümü ({$baseVersion}), mevcut aktif sürümden ({$currentActiveVer}) eskidir. Lütfen taslağınızı güncelleyip tekrar deneyin.")
                : "Yayın çakışması: Taslak temel sürümü ({$baseVersion}), mevcut aktif sürümden ({$currentActiveVer}) eskidir. Lütfen taslağınızı güncelleyip tekrar deneyin.";
            throw new HttpException(409, $conflictMsg, 409);
        }

        return $currentActiveVer + 1;
    }

    private function getCurrentCategoryTreeVersion(PDO|MemoryPdo $pdo, string $tenantId): int
    {
        $treeStateStmt = $pdo->prepare('SELECT tree_version FROM category_tree_state WHERE tenant_id = ? LIMIT 1');
        $treeStateStmt->execute([$tenantId]);
        return (int)($treeStateStmt->fetchColumn() ?: 1);
    }

    private function recordRelease(
        PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $nextReleaseVersion, int $userId,
        array $manifest, int $catTreeVersion, ?string $idempotencyKey, ?string $note,
        array $resourceMutations, array $snapshots, string $now
    ): int {
        $insRelease = $pdo->prepare('
            INSERT INTO forum_design_releases (tenant_id, theme, release_version, publisher_id, manifest_json, category_tree_version, idempotency_key, note, resource_mutations_json, rollback_snapshot_json, published_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $insRelease->execute([
            $tenantId, $theme, $nextReleaseVersion, $userId,
            json_encode($manifest, JSON_UNESCAPED_UNICODE),
            $catTreeVersion, $idempotencyKey, $note,
            !empty($resourceMutations) ? json_encode($resourceMutations, JSON_UNESCAPED_UNICODE) : null,
            !empty($snapshots) ? json_encode($snapshots, JSON_UNESCAPED_UNICODE) : null,
            $now,
        ]);

        return (int)$pdo->lastInsertId();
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

    private function getUserRoleId(int $userId, PDO|MemoryPdo $pdo): int
    {
        $stmt = $pdo->prepare('SELECT role_id FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        return (int)($stmt->fetchColumn() ?: 0);
    }
}
