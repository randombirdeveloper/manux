<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Domain\Entities\User;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;

final class DecorationService
{
    private EntityStoreInterface $em;
    private Connection $connection;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Connection $connection = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function getConnection(): Connection
    {
        return $this->connection;
    }

    public function getAvailableFrames(int $userReputation = 0, ?int $userRoleId = null): array
    {
        $all = $this->em->findBy(AvatarFrame::class, ['is_active' => 1], ['min_reputation' => 'ASC']);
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
        $user = $this->em->find(User::class, $userId);
        if (!$user instanceof User) {
            return false;
        }

        $user->avatar_frame_id = $frameId;
        $this->em->save($user);

        return true;
    }

    public function setBanner(int $userId, string $bannerUrl): bool
    {
        $user = $this->em->find(User::class, $userId);
        if (!$user instanceof User) {
            return false;
        }

        $user->banner_url = $bannerUrl;
        $this->em->save($user);

        return true;
    }

    public function getFrame(int $id): ?AvatarFrame
    {
        $frame = $this->em->find(AvatarFrame::class, $id);
        return $frame instanceof AvatarFrame ? $frame : null;
    }
}
