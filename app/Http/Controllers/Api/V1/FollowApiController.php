<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\User;
use App\Domain\Repositories\UserFollowRepositoryInterface;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use Psr\Http\Message\ServerRequestInterface;

class FollowApiController extends ApiController
{
    private UserFollowRepositoryInterface $follows;
    private UserRepositoryInterface $users;
    private Translator $translator;

    public function __construct(
        ?UserFollowRepositoryInterface $follows = null,
        ?UserRepositoryInterface $users = null,
        ?Translator $translator = null
    ) {
        parent::__construct();
        $this->follows = $follows ?? app(UserFollowRepositoryInterface::class);
        $this->users = $users ?? app(UserRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function follow(ServerRequestInterface $request, int|string $id): Psr7Response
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

        $this->follows->follow($userId, $targetId);
        $this->invalidateProfileCache($targetId);
        $this->invalidateProfileCache($userId);

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('messages.followed_successfully'),
            'following' => true,
            'follower_count' => $this->follows->getFollowerCount($targetId),
        ]);
    }

    public function unfollow(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $targetId = (int)$id;

        $this->follows->unfollow($userId, $targetId);
        $this->invalidateProfileCache($targetId);
        $this->invalidateProfileCache($userId);

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('messages.unfollowed_successfully'),
            'following' => false,
            'follower_count' => $this->follows->getFollowerCount($targetId),
        ]);
    }

    public function followers(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        $targetId = (int)$id;
        $items = $this->follows->getFollowers($targetId);
        $count = $this->follows->getFollowerCount($targetId);

        return $this->jsonResponse([
            'count' => $count,
            'followers' => $items,
        ]);
    }

    public function following(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        $targetId = (int)$id;
        $items = $this->follows->getFollowing($targetId);
        $count = $this->follows->getFollowingCount($targetId);

        return $this->jsonResponse([
            'count' => $count,
            'following' => $items,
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
