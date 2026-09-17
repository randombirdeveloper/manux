<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\EntityManager;
use App\Domain\Entities\ProfileVisitor;
use App\Domain\Entities\User;
use App\Domain\Repositories\ProfileVisitorRepositoryInterface;

class EntityManagerProfileVisitorRepository implements ProfileVisitorRepositoryInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : new EntityManager());
    }

    public function find(int $id): ?object
    {
        return $this->em->find(ProfileVisitor::class, $id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(ProfileVisitor::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(ProfileVisitor::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?object
    {
        return $this->em->findOneBy(ProfileVisitor::class, $criteria);
    }

    public function save(object $entity): void
    {
        if (!$entity instanceof ProfileVisitor) {
            return;
        }

        $this->recordVisit($entity->profile_user_id, $entity->visitor_user_id);
    }

    public function delete(object $entity): void
    {
        if ($entity instanceof ProfileVisitor) {
            $this->em->delete($entity);
        }
    }

    public function recordVisit(int $profileUserId, int $visitorUserId): void
    {
        if ($profileUserId <= 0 || $visitorUserId <= 0 || $profileUserId === $visitorUserId) {
            return;
        }

        $existing = $this->em->findOneBy(ProfileVisitor::class, [
            'profile_user_id' => $profileUserId,
            'visitor_user_id' => $visitorUserId,
        ]);

        if ($existing instanceof ProfileVisitor) {
            $existing->visited_at = date('Y-m-d H:i:s');
            $this->em->save($existing);
            return;
        }

        $visit = new ProfileVisitor();
        $visit->profile_user_id = $profileUserId;
        $visit->visitor_user_id = $visitorUserId;
        $visit->visited_at = date('Y-m-d H:i:s');

        $this->em->save($visit);
    }

    public function getRecentVisitors(int $profileUserId, int $limit = 20): array
    {
        $safeLimit = max(1, min($limit, 100));

        $visits = $this->em->findBy(
            ProfileVisitor::class,
            ['profile_user_id' => $profileUserId],
            ['visited_at' => 'DESC'],
            $safeLimit
        );

        $visitorIds = [];
        foreach ($visits as $visit) {
            if ($visit instanceof ProfileVisitor && (int)$visit->visitor_user_id > 0) {
                $visitorIds[] = (int)$visit->visitor_user_id;
            }
        }
        $visitorIds = array_values(array_unique($visitorIds));

        $userMap = [];
        if (!empty($visitorIds)) {
            $users = $this->em->findBy(User::class, ['id' => $visitorIds]);
            foreach ($users as $user) {
                if ($user instanceof User) {
                    $userMap[(int)$user->id] = $user;
                }
            }
        }

        $results = [];
        foreach ($visits as $visit) {
            if ($visit instanceof ProfileVisitor && isset($userMap[(int)$visit->visitor_user_id])) {
                $user = $userMap[(int)$visit->visitor_user_id];
                $results[] = [
                    'id' => (int) $user->id,
                    'username' => (string) $user->username,
                    'reputation' => (int) $user->reputation,
                    'visited_at' => (string) $visit->visited_at,
                    'avatar' => (string) ($user->avatar ?? ''),
                    'custom_title' => (string) ($user->custom_title ?? ''),
                ];
            }
        }

        return $results;
    }

    public function getVisitorCount(int $profileUserId): int
    {
        return $this->em->count(ProfileVisitor::class, [
            'profile_user_id' => $profileUserId,
        ]);
    }
}
