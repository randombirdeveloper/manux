<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Service;

use App\Auth\RbacEngine;
use App\Cache\HybridCacheManager;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Domain\Enums\SystemCapability;
use App\Exceptions\ForbiddenException;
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
    private DesignReleaseRecorder $releaseRecorder;

    public function __construct(
        ?EntityManager $em = null,
        ?DesignDraftService $draftService = null,
        ?RbacEngine $rbac = null,
        ?OutboxWriterInterface $outbox = null,
        ?DesignLayoutPublisher $layoutPublisher = null,
        ?DesignResourcePublisher $resourcePublisher = null,
        ?DesignReleaseRecorder $releaseRecorder = null
    ) {
        $container = Container::getInstance();
        $this->em = $em ?? ($container->has(EntityManager::class) ? $container->get(EntityManager::class) : new EntityManager(new Connection()));
        $this->draftService = $draftService ?? new DesignDraftService($this->em);
        $this->rbac = $rbac ?? ($container->has(RbacEngine::class) ? $container->get(RbacEngine::class) : null);
        $this->outbox = $outbox ?? ($container->has(OutboxWriterInterface::class) ? $container->get(OutboxWriterInterface::class) : null);
        $this->layoutPublisher = $layoutPublisher ?? new DesignLayoutPublisher();
        $this->resourcePublisher = $resourcePublisher ?? new DesignResourcePublisher();
        $this->releaseRecorder = $releaseRecorder ?? new DesignReleaseRecorder();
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
            $duplicate = $this->releaseRecorder->checkIdempotency($conn, (string)$draft['tenant_id'], (string)$draft['theme'], $idempotencyKey);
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
        $container = Container::getInstance();
        if (class_exists(HybridCacheManager::class) && $container->has(HybridCacheManager::class)) {
            try {
                $container->get(HybridCacheManager::class)->invalidateTags(['layout', 'layout:' . $theme, 'navigation', 'categories', 'settings']);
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
            $hasRootOrAdmin = $this->rbac->roleHasPermission($userRoleId, SystemCapability::ROOT)
                || $this->rbac->roleHasPermission($userRoleId, SystemCapability::ADMIN_ACCESS);
            if ($hasRootOrAdmin) {
                return;
            }

            if (!$this->rbac->roleHasPermission($userRoleId, SystemCapability::MANAGE_THEMES) ||
                !$this->rbac->roleHasPermission($userRoleId, SystemCapability::PAGEBUILDER_PUBLISH)) {
                throw new ForbiddenException((string)__('builder.publish_no_permission_title'));
            }

            if (!empty($draft['category_mutations']) || !empty($draft['resource_mutations']['category'])) {
                if (!$this->rbac->roleHasPermission($userRoleId, SystemCapability::CATEGORY_EDIT)) {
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

        $nextReleaseVersion = $this->releaseRecorder->resolveNextVersion($conn, $tenantId, $theme, $baseVersion);
        $now = date('Y-m-d H:i:s');
        $manifest = $this->layoutPublisher->publishDocuments($conn, $tenantId, $theme, $userId, $nextReleaseVersion, $documents, $now);

        $resResult = $this->resourcePublisher->apply($conn->getPdo(), $tenantId, $theme, $userId, $resourceMutations);
        $snapshots = $resResult['snapshots'] ?? [];

        $catTreeVersion = $this->releaseRecorder->getCurrentCategoryTreeVersion($conn, $tenantId);

        $releaseId = $this->releaseRecorder->recordRelease(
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

        $this->releaseRecorder->finalizeReleaseState($conn, $tenantId, $theme, $draftId, $nextReleaseVersion, $releaseId, $now);

        return [
            'release_id' => $releaseId, 'release_version' => $nextReleaseVersion, 'category_tree_version' => $catTreeVersion,
            'published_at' => $now, 'manifest' => $manifest, 'resource_mutations' => $resourceMutations,
            'message' => function_exists('__') ? (string)__('builder.publish_success_title', [], 'Tasarım başarıyla yayınlandı.') : 'Tasarım başarıyla yayınlandı.',
        ];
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
