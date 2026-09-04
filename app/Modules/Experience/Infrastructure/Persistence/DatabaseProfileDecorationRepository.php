<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Modules\Experience\Domain\Repository\ProfileDecorationRepositoryInterface;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;

class DatabaseProfileDecorationRepository implements ProfileDecorationRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function findAllFrames(): array
    {
        return $this->entityStore->findBy(AvatarFrame::class, [], ['min_reputation' => 'ASC']);
    }

    public function findActiveFrames(): array
    {
        return $this->entityStore->findBy(AvatarFrame::class, ['is_active' => 1], ['min_reputation' => 'ASC']);
    }

    public function findFrameById(int $id): ?AvatarFrame
    {
        $frame = $this->entityStore->find(AvatarFrame::class, $id);
        return $frame instanceof AvatarFrame ? $frame : null;
    }

    public function saveFrame(AvatarFrame $frame): void
    {
        $this->entityStore->save($frame);
    }

    public function deleteFrame(AvatarFrame $frame): void
    {
        $this->entityStore->delete($frame);
        $this->entityStore->flush();
    }

    public function equipFrame(int $userId, ?int $frameId): bool
    {
        $user = $this->entityStore->find(User::class, $userId);
        if (!$user instanceof User) {
            return false;
        }

        $user->avatar_frame_id = $frameId;
        $this->entityStore->save($user);

        return true;
    }

    public function setBanner(int $userId, string $bannerUrl): bool
    {
        $user = $this->entityStore->find(User::class, $userId);
        if (!$user instanceof User) {
            return false;
        }

        $user->banner_url = $bannerUrl;
        $this->entityStore->save($user);

        return true;
    }
}
