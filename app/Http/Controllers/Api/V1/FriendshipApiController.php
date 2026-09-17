<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\NotificationEntity;
use App\Domain\Entities\User;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use Psr\Http\Message\ServerRequestInterface;

class FriendshipApiController extends ApiController
{
    private UserFriendshipRepositoryInterface $friendships;
    private UserPrivacySettingRepositoryInterface $privacySettings;
    private UserRepositoryInterface $users;
    private NotificationRepositoryInterface $notifications;
    private Translator $translator;

    public function __construct(
        ?UserFriendshipRepositoryInterface $friendships = null,
        ?UserPrivacySettingRepositoryInterface $privacySettings = null,
        ?UserRepositoryInterface $users = null,
        ?NotificationRepositoryInterface $notifications = null,
        ?Translator $translator = null
    ) {
        parent::__construct();
        $this->friendships = $friendships ?? app(UserFriendshipRepositoryInterface::class);
        $this->privacySettings = $privacySettings ?? app(UserPrivacySettingRepositoryInterface::class);
        $this->users = $users ?? app(UserRepositoryInterface::class);
        $this->notifications = $notifications ?? app(NotificationRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function sendFriendRequest(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $targetId = (int)$id;

        if ($targetId <= 0 || $targetId === $userId) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 400);
        }

        $targetUser = $this->users->find($targetId);
        if (!$targetUser instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        $req = $this->friendships->sendRequest($userId, $targetId);

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('messages.friend_request_sent'),
            'status' => $req->status,
        ]);
    }

    public function acceptFriendRequest(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $requestId = (int)$id;

        $accepted = $this->friendships->acceptRequest($requestId, $userId);
        if ($accepted === null) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $currentUser = $this->users->find($userId);
        $currentName = $currentUser instanceof User ? $currentUser->username : 'User';

        $notification = new NotificationEntity();
        $notification->user_id = $accepted->requester_id;
        $notification->type = 'friend_request_accepted';
        $notification->data = (string)json_encode([
            'source_type' => 'social',
            'title' => $this->translator->trans('messages.notification_friend_accepted_title'),
            'message' => $this->translator->trans('messages.notification_friend_accepted_text', ['username' => $currentName]),
            'icon' => 'fa-user-check',
            'color' => 'text-success-400',
            'bg' => 'bg-success-500/15',
            'user_id' => $userId,
        ], JSON_UNESCAPED_UNICODE);

        $this->notifications->save($notification);
        $this->invalidateProfileCache($accepted->requester_id);
        $this->invalidateProfileCache($userId);

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('messages.friend_request_accepted'),
        ]);
    }

    public function rejectFriendRequest(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $requestId = (int)$id;

        $rejected = $this->friendships->rejectRequest($requestId, $userId);
        if ($rejected === null) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('messages.friend_request_rejected'),
        ]);
    }

    public function removeFriend(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $targetId = (int)$id;

        $this->friendships->removeFriend($userId, $targetId);
        $this->invalidateProfileCache($targetId);
        $this->invalidateProfileCache($userId);

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('messages.friend_removed'),
        ]);
    }

    public function friends(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        $targetId = (int)$id;
        $currentUserId = $this->currentUserId($request);

        $privacy = $this->privacySettings->getByUserId($targetId);
        $isFriend = $currentUserId > 0 && $this->friendships->areFriends($currentUserId, $targetId);
        $isSelf = $currentUserId > 0 && $currentUserId === $targetId;

        if (!$privacy->canViewFriends($isFriend, $isSelf)) {
            return $this->jsonResponse([
                'hidden' => true,
                'count' => 0,
                'friends' => [],
                'message' => $this->translator->trans('theme.profile.friends_hidden'),
            ]);
        }

        $items = $this->friendships->getFriends($targetId);
        $count = $this->friendships->getFriendCount($targetId);

        return $this->jsonResponse([
            'hidden' => false,
            'count' => $count,
            'friends' => $items,
        ]);
    }

    public function pendingRequests(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $items = $this->friendships->getPendingRequests($userId);

        return $this->jsonResponse([
            'count' => count($items),
            'requests' => $items,
        ]);
    }

    private function invalidateProfileCache(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $cache = function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)
            ? app(\App\Cache\HybridCacheManager::class)
            : (function_exists('app') && app()->has(\Psr\SimpleCache\CacheInterface::class) ? app(\Psr\SimpleCache\CacheInterface::class) : null);

        if ($cache !== null) {
            $cache->delete("user_profile_aggregates_{$userId}");
        }
    }
}
