<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Query;

use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class GetForumStatsQueryHandler
{
    public function __construct(
        private readonly ?ThreadRepositoryInterface $threadRepository = null,
        private readonly ?PostRepositoryInterface $postRepository = null,
        private readonly ?UserRepositoryInterface $userRepository = null
    ) {
    }

    public function handle(GetForumStatsQuery $query): ForumStatsResultDto
    {
        $threadsCount = 0;
        $postsCount = 0;
        $membersCount = 0;
        $latestMemberName = '';

        if ($this->threadRepository !== null) {
            $criteria = $query->categoryId !== null ? ['category_id' => $query->categoryId] : [];
            $threadsCount = (int)$this->threadRepository->count($criteria);
        }

        if ($this->postRepository !== null && $query->categoryId === null) {
            $postsCount = (int)$this->postRepository->count([]);
        }

        if ($this->userRepository !== null && $query->categoryId === null) {
            $membersCount = (int)$this->userRepository->count([]);
            $latest = $this->userRepository->findBy([], ['id' => 'DESC'], 1);
            if (!empty($latest[0])) {
                $u = $latest[0];
                $latestMemberName = is_object($u) ? (string)($u->username ?? '') : (string)($u['username'] ?? '');
            }
        }

        return new ForumStatsResultDto(
            threadsCount: $threadsCount,
            postsCount: $postsCount,
            membersCount: $membersCount,
            latestMemberName: $latestMemberName
        );
    }
}
