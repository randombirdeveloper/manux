<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Repositories\UserRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class ForumStatisticsService
{
    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?UserRepositoryInterface $users = null
    ) {
    }

    public function getStats(): array
    {
        $threadCount = $this->threads?->count() ?? 0;
        $postCount = $this->posts?->count() ?? 0;
        $memberCount = $this->users?->count() ?? 0;

        $latestMember = '';
        if ($this->users !== null) {
            $latest = $this->users->findBy([], ['id' => 'DESC'], 1);
            if (!empty($latest) && isset($latest[0])) {
                $latestMember = (string)($latest[0]->username ?? '');
            }
        }

        $onlineMembers = [];
        if ($this->users !== null) {
            $recent = $this->users->findBy([], ['updated_at' => 'DESC'], 12);
            foreach ($recent as $u) {
                $onlineMembers[] = [
                    'id' => (int)($u->id ?? 0),
                    'username' => (string)($u->username ?? ''),
                    'avatar' => (string)($u->avatar ?? ''),
                ];
            }
        }

        $latestThreads = [];
        if ($this->threads !== null) {
            $latestThreads = $this->threads->findLatest(5);
        }

        return [
            'threads' => $threadCount,
            'posts' => $postCount,
            'members' => $memberCount,
            'latest_member' => $latestMember,
            'online_members' => $onlineMembers,
            'latest_threads' => $latestThreads,
        ];
    }
}
