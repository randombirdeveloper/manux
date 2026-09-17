<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Domain\Entities\UserFollow;
use App\Domain\Repositories\UserFollowRepositoryInterface;

class EntityManagerUserFollowRepository implements UserFollowRepositoryInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : new EntityManager());
    }

    public function find(int $id): ?object
    {
        return $this->em->find(UserFollow::class, $id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(UserFollow::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(UserFollow::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?object
    {
        return $this->em->findOneBy(UserFollow::class, $criteria);
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function follow(int $followerId, int $followingId): bool
    {
        if ($followerId === $followingId) {
            return false;
        }

        if ($this->isFollowing($followerId, $followingId)) {
            return false;
        }

        $follow = new UserFollow();
        $follow->follower_id = $followerId;
        $follow->following_id = $followingId;
        $follow->created_at = date('Y-m-d H:i:s');

        $this->em->save($follow);

        return true;
    }

    public function unfollow(int $followerId, int $followingId): bool
    {
        $existing = $this->em->findOneBy(UserFollow::class, [
            'follower_id' => $followerId,
            'following_id' => $followingId,
        ]);

        if ($existing === null) {
            return false;
        }

        $this->em->delete($existing);

        return true;
    }

    public function isFollowing(int $followerId, int $followingId): bool
    {
        $existing = $this->em->findOneBy(UserFollow::class, [
            'follower_id' => $followerId,
            'following_id' => $followingId,
        ]);

        return $existing !== null;
    }

    public function getFollowers(int $userId, int $limit = 50, int $offset = 0): array
    {
        $follows = $this->em->findBy(
            UserFollow::class,
            ['following_id' => $userId],
            ['id' => 'DESC'],
            $limit,
            $offset
        );

        $results = [];
        foreach ($follows as $follow) {
            if ($follow instanceof UserFollow) {
                $user = $this->em->find(User::class, (int) $follow->follower_id);
                if ($user instanceof User) {
                    $results[] = [
                        'id' => (int) $user->id,
                        'username' => (string) $user->username,
                        'avatar' => (string) ($user->avatar ?? ''),
                        'custom_title' => (string) ($user->custom_title ?? ''),
                        'reputation' => (int) $user->reputation,
                    ];
                }
            }
        }

        return $results;
    }

    public function getFollowing(int $userId, int $limit = 50, int $offset = 0): array
    {
        $follows = $this->em->findBy(
            UserFollow::class,
            ['follower_id' => $userId],
            ['id' => 'DESC'],
            $limit,
            $offset
        );

        $results = [];
        foreach ($follows as $follow) {
            if ($follow instanceof UserFollow) {
                $user = $this->em->find(User::class, (int) $follow->following_id);
                if ($user instanceof User) {
                    $results[] = [
                        'id' => (int) $user->id,
                        'username' => (string) $user->username,
                        'avatar' => (string) ($user->avatar ?? ''),
                        'custom_title' => (string) ($user->custom_title ?? ''),
                        'reputation' => (int) $user->reputation,
                    ];
                }
            }
        }

        return $results;
    }

    public function getFollowerCount(int $userId): int
    {
        return $this->em->count(UserFollow::class, ['following_id' => $userId]);
    }

    public function getFollowingCount(int $userId): int
    {
        return $this->em->count(UserFollow::class, ['follower_id' => $userId]);
    }

    public function getFollowerIds(int $userId): array
    {
        $follows = $this->em->findBy(UserFollow::class, ['following_id' => $userId]);

        $ids = [];
        foreach ($follows as $follow) {
            if ($follow instanceof UserFollow) {
                $ids[] = (int) $follow->follower_id;
            }
        }

        return $ids;
    }
}
