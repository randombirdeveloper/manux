<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Services;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListLikeRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\PdoMediaListLikeRepository;
use InvalidArgumentException;
use PDO;

class MediaListLikeService
{
    private MediaListLikeRepositoryInterface $likeRepo;

    public function __construct(
        MediaListLikeRepositoryInterface|Connection|PDO|MemoryPdo|null $likeRepo = null,
        PDO|MemoryPdo|null $pdo = null,
        private ?MediaCustomListRepositoryInterface $customListRepo = null,
        private ?MediaTierListRepositoryInterface $tierListRepo = null,
        private ?MediaPolicyService $policyService = null
    ) {
        if ($likeRepo instanceof MediaListLikeRepositoryInterface) {
            $this->likeRepo = $likeRepo;
        } else {
            $this->likeRepo = new PdoMediaListLikeRepository(
                $likeRepo instanceof Connection ? $likeRepo : null,
                $pdo ?? ($likeRepo instanceof PDO || $likeRepo instanceof MemoryPdo ? $likeRepo : null)
            );
        }
    }

    public function like(int $userId, ?int $roleId, string $kind, int $id, string $tenantId = 'default'): array
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException(__('media.errors.unauthorized'));
        }

        if ($kind !== 'collection' && $kind !== 'tier') {
            throw new InvalidArgumentException(__('media.errors.not_found'));
        }

        if ($this->policyService !== null && !$this->policyService->canLikeList($userId, $roleId)) {
            throw new InvalidArgumentException(__('media.errors.unauthorized'));
        }

        if ($kind === 'collection') {
            $list = $this->customListRepo?->findById($id);
            if ($list === null || $list->getVisibility() === MediaVisibility::PRIVATE) {
                throw new InvalidArgumentException(__('media.errors.list_not_found'));
            }
            if ($this->policyService !== null && !$this->policyService->canViewCustomList($userId, $roleId, $list)) {
                throw new InvalidArgumentException(__('media.errors.list_not_found'));
            }
        } else {
            $tierList = $this->tierListRepo?->findById($id);
            if ($tierList === null || $tierList->getVisibility() === MediaVisibility::PRIVATE) {
                throw new InvalidArgumentException(__('media.errors.tier_list_not_found'));
            }
            if ($this->policyService !== null && !$this->policyService->canViewTierList($userId, $roleId, $tierList)) {
                throw new InvalidArgumentException(__('media.errors.tier_list_not_found'));
            }
        }

        $likeCount = $this->likeRepo->addLike($kind, $id, $userId, $tenantId);

        return [
            'success' => true,
            'liked' => true,
            'like_count' => $likeCount,
        ];
    }

    public function unlike(int $userId, ?int $roleId, string $kind, int $id, string $tenantId = 'default'): array
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException(__('media.errors.unauthorized'));
        }

        if ($kind !== 'collection' && $kind !== 'tier') {
            throw new InvalidArgumentException(__('media.errors.not_found'));
        }

        if ($this->policyService !== null && !$this->policyService->canLikeList($userId, $roleId)) {
            throw new InvalidArgumentException(__('media.errors.unauthorized'));
        }

        $likeCount = $this->likeRepo->removeLike($kind, $id, $userId, $tenantId);

        return [
            'success' => true,
            'liked' => false,
            'like_count' => $likeCount,
        ];
    }

    public function isLiked(int $userId, string $kind, int $id, string $tenantId = 'default'): bool
    {
        return $this->likeRepo->isLiked($kind, $id, $userId, $tenantId);
    }
}
