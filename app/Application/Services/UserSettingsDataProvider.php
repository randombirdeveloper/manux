<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Entities\User;
use App\Domain\Repositories\BookmarkRepositoryInterface;
use App\Domain\Repositories\PendingEmailChangeRepositoryInterface;
use App\Domain\Repositories\SubscriptionRepositoryInterface;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class UserSettingsDataProvider
{
    public function __construct(
        private readonly ?UserRepositoryInterface $userRepo = null,
        private readonly ?BookmarkRepositoryInterface $bookmarkRepo = null,
        private readonly ?SubscriptionRepositoryInterface $subscriptionRepo = null,
        private readonly ?UserFriendshipRepositoryInterface $friendshipRepo = null,
        private readonly ?PendingEmailChangeRepositoryInterface $pendingEmailRepo = null
    ) {
    }

    public function getSidebarData(int $userId): array
    {
        $user = $this->getUserRepo()->find($userId);

        $totalBookmarks = $this->getBookmarkRepo()->count(['user_id' => $userId]);
        $totalSubscriptions = $this->getSubscriptionRepo()->count(['user_id' => $userId]);
        $pendingRequests = $this->getFriendshipRepo()->getPendingRequests($userId);
        $pendingFriendsCount = count($pendingRequests);

        $activePendingEmail = $this->getPendingEmailRepo()->findActiveByUserId($userId);

        return [
            'user' => $user,
            'totalBookmarks' => $totalBookmarks,
            'totalSubscriptions' => $totalSubscriptions,
            'pendingFriendsCount' => $pendingFriendsCount,
            'pendingRequests' => $pendingRequests,
            'activePendingEmail' => $activePendingEmail,
        ];
    }

    private function getUserRepo(): UserRepositoryInterface
    {
        return $this->userRepo ?? app(UserRepositoryInterface::class);
    }

    private function getBookmarkRepo(): BookmarkRepositoryInterface
    {
        return $this->bookmarkRepo ?? app(BookmarkRepositoryInterface::class);
    }

    private function getSubscriptionRepo(): SubscriptionRepositoryInterface
    {
        return $this->subscriptionRepo ?? app(SubscriptionRepositoryInterface::class);
    }

    private function getFriendshipRepo(): UserFriendshipRepositoryInterface
    {
        return $this->friendshipRepo ?? app(UserFriendshipRepositoryInterface::class);
    }

    private function getPendingEmailRepo(): PendingEmailChangeRepositoryInterface
    {
        return $this->pendingEmailRepo ?? app(PendingEmailChangeRepositoryInterface::class);
    }
}
