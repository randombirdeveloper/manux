<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Vote;
use App\Domain\Repositories\VoteRepositoryInterface as LegacyVoteRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;

class DatabaseVoteRepository implements VoteRepositoryInterface, LegacyVoteRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function find(int $id): ?Vote
    {
        $res = $this->entityStore->find(Vote::class, $id);
        return $res instanceof Vote ? $res : null;
    }

    public function findByUserAndTarget(int $userId, string $votableType, int $votableId): ?Vote
    {
        $res = $this->entityStore->findOneBy(Vote::class, [
            'user_id' => $userId,
            'votable_type' => $votableType,
            'votable_id' => $votableId,
        ]);
        return $res instanceof Vote ? $res : null;
    }

    public function sumByTarget(string $votableType, int $votableId): int
    {
        $sum = $this->entityStore->sum(Vote::class, 'value', [
            'votable_type' => $votableType,
            'votable_id' => $votableId,
        ]);
        return (int)$sum;
    }

    public function save(object $vote): void
    {
        assert($vote instanceof Vote);
        if ($vote->created_at === '') {
            $vote->created_at = date('Y-m-d H:i:s');
        }
        $this->entityStore->save($vote);
    }

    public function delete(object $vote): void
    {
        assert($vote instanceof Vote);
        $this->entityStore->delete($vote);
    }
}
