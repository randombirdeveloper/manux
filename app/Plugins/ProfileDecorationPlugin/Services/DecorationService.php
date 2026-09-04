<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin\Services;

use App\Modules\Experience\Domain\Repository\ProfileDecorationRepositoryInterface;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;

final class DecorationService
{
    private ?ProfileDecorationRepositoryInterface $repository;

    public function __construct(
        ?ProfileDecorationRepositoryInterface $repository = null
    ) {
        if ($repository !== null) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(ProfileDecorationRepositoryInterface::class)) {
            $this->repository = app(ProfileDecorationRepositoryInterface::class);
        } else {
            $this->repository = null;
        }
    }

    public function getAvailableFrames(int $userReputation = 0, ?int $userRoleId = null): array
    {
        $all = $this->repository->findActiveFrames();
        $available = [];

        foreach ($all as $frame) {
            if (!$frame instanceof AvatarFrame) {
                continue;
            }
            if ($userReputation < $frame->min_reputation) {
                continue;
            }
            if ($frame->role_id !== null && $frame->role_id > 0 && $userRoleId !== $frame->role_id) {
                continue;
            }
            $available[] = $frame;
        }

        return $available;
    }

    public function equipFrame(int $userId, ?int $frameId): bool
    {
        return $this->repository->equipFrame($userId, $frameId);
    }

    public function setBanner(int $userId, string $bannerUrl): bool
    {
        return $this->repository->setBanner($userId, $bannerUrl);
    }

    public function getFrame(int $id): ?AvatarFrame
    {
        return $this->repository->findFrameById($id);
    }
}
