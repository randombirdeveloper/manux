<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;

interface ProfileDecorationRepositoryInterface
{
    public function findAllFrames(): array;

    public function findActiveFrames(): array;

    public function findFrameById(int $id): ?AvatarFrame;

    public function saveFrame(AvatarFrame $frame): void;

    public function deleteFrame(AvatarFrame $frame): void;

    public function equipFrame(int $userId, ?int $frameId): bool;

    public function setBanner(int $userId, string $bannerUrl): bool;
}
