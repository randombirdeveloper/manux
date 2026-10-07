<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Domain\Entities\UserFriendship;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;

class EntityManagerUserFriendshipRepository implements UserFriendshipRepositoryInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : new EntityManager());
    }

    public function find(int $id): ?object
    {
        return $this->em->find(UserFriendship::class, $id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(UserFriendship::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(UserFriendship::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?object
    {
        return $this->em->findOneBy(UserFriendship::class, $criteria);
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function sendRequest(int $requesterId, int $addresseeId): UserFriendship
    {
        if ($requesterId === $addresseeId) {
            throw new \InvalidArgumentException('Cannot friend oneself');
        }

        $existing = $this->findBetween($requesterId, $addresseeId);
        if ($existing !== null) {
            if ((int) $existing->status === UserFriendship::STATUS_REJECTED) {
                $existing->requester_id = $requesterId;
                $existing->addressee_id = $addresseeId;
                $existing->status = UserFriendship::STATUS_PENDING;
                $existing->updated_at = date('Y-m-d H:i:s');
                $this->em->save($existing);
            }
            return $existing;
        }

        $friendship = new UserFriendship();
        $friendship->requester_id = $requesterId;
        $friendship->addressee_id = $addresseeId;
        $friendship->status = UserFriendship::STATUS_PENDING;
        $friendship->created_at = date('Y-m-d H:i:s');
        $friendship->updated_at = date('Y-m-d H:i:s');

        $this->em->save($friendship);

        return $friendship;
    }

    public function acceptRequest(int $requestId, int $userId): ?UserFriendship
    {
        $friendship = $this->em->find(UserFriendship::class, $requestId);
        if (!$friendship instanceof UserFriendship) {
            return null;
        }

        if ((int) $friendship->addressee_id !== $userId) {
            return null;
        }

        $friendship->status = UserFriendship::STATUS_ACCEPTED;
        $friendship->updated_at = date('Y-m-d H:i:s');

        $this->em->save($friendship);

        return $friendship;
    }

    public function rejectRequest(int $requestId, int $userId): ?UserFriendship
    {
        $friendship = $this->em->find(UserFriendship::class, $requestId);
        if (!$friendship instanceof UserFriendship) {
            return null;
        }

        if ((int) $friendship->addressee_id !== $userId) {
            return null;
        }

        $friendship->status = UserFriendship::STATUS_REJECTED;
        $friendship->updated_at = date('Y-m-d H:i:s');

        $this->em->save($friendship);

        return $friendship;
    }

    public function removeFriend(int $userId1, int $userId2): bool
    {
        $friendship = $this->findBetween($userId1, $userId2);
        if ($friendship === null) {
            return false;
        }

        $this->em->delete($friendship);

        return true;
    }

    public function areFriends(int $userId1, int $userId2): bool
    {
        $friendship = $this->findBetween($userId1, $userId2);
        return $friendship !== null && $friendship->isAccepted();
    }

    public function getFriendshipStatus(int $userId1, int $userId2): ?int
    {
        $friendship = $this->findBetween($userId1, $userId2);
        return $friendship !== null ? (int) $friendship->status : null;
    }

    public function getPendingRequests(int $userId): array
    {
        $requests = $this->em->findBy(
            UserFriendship::class,
            ['addressee_id' => $userId, 'status' => UserFriendship::STATUS_PENDING],
            ['created_at' => 'DESC']
        );

        $results = [];
        foreach ($requests as $req) {
            if ($req instanceof UserFriendship) {
                $user = $this->em->find(User::class, (int) $req->requester_id);
                if ($user instanceof User) {
                    $results[] = [
                        'id' => (int) $req->id,
                        'request_id' => (int) $req->id,
                        'user_id' => (int) $user->id,
                        'username' => (string) $user->username,
                        'avatar' => (string) ($user->avatar ?? ''),
                        'created_at' => (string) $req->created_at,
                    ];
                }
            }
        }

        return $results;
    }

    public function getFriends(int $userId, int $limit = 50, int $offset = 0): array
    {
        $asRequester = $this->em->findBy(
            UserFriendship::class,
            ['requester_id' => $userId, 'status' => UserFriendship::STATUS_ACCEPTED],
            ['updated_at' => 'DESC']
        );

        $asAddressee = $this->em->findBy(
            UserFriendship::class,
            ['addressee_id' => $userId, 'status' => UserFriendship::STATUS_ACCEPTED],
            ['updated_at' => 'DESC']
        );

        $all = array_merge($asRequester, $asAddressee);
        usort($all, static fn (UserFriendship $a, UserFriendship $b): int => strcmp($b->updated_at, $a->updated_at));

        $slice = array_slice($all, $offset, $limit);

        $friends = [];
        foreach ($slice as $friendship) {
            if ($friendship instanceof UserFriendship) {
                $friendId = (int) $friendship->requester_id === $userId
                    ? (int) $friendship->addressee_id
                    : (int) $friendship->requester_id;

                $user = $this->em->find(User::class, $friendId);
                if ($user instanceof User) {
                    $friends[] = [
                        'id' => (int) $user->id,
                        'username' => (string) $user->username,
                        'avatar' => (string) ($user->avatar ?? ''),
                        'custom_title' => (string) ($user->custom_title ?? ''),
                        'reputation' => (int) $user->reputation,
                    ];
                }
            }
        }

        return $friends;
    }

    public function getFriendCount(int $userId): int
    {
        $c1 = $this->em->count(UserFriendship::class, [
            'requester_id' => $userId,
            'status' => UserFriendship::STATUS_ACCEPTED,
        ]);

        $c2 = $this->em->count(UserFriendship::class, [
            'addressee_id' => $userId,
            'status' => UserFriendship::STATUS_ACCEPTED,
        ]);

        return $c1 + $c2;
    }

    public function findRequest(int $requesterId, int $addresseeId): ?UserFriendship
    {
        $result = $this->em->findOneBy(UserFriendship::class, [
            'requester_id' => $requesterId,
            'addressee_id' => $addresseeId,
        ]);

        return $result instanceof UserFriendship ? $result : null;
    }

    public function findBetween(int $userId1, int $userId2): ?UserFriendship
    {
        $direct = $this->em->findOneBy(UserFriendship::class, [
            'requester_id' => $userId1,
            'addressee_id' => $userId2,
        ]);

        if ($direct instanceof UserFriendship) {
            return $direct;
        }

        $inverse = $this->em->findOneBy(UserFriendship::class, [
            'requester_id' => $userId2,
            'addressee_id' => $userId1,
        ]);

        if ($inverse instanceof UserFriendship) {
            return $inverse;
        }

        return null;
    }
}
