<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Query;

final class ForumStatsResultDto
{
    private int $threadsCount;
    private int $postsCount;
    private int $membersCount;
    private string $latestMemberName;

    public function __construct(
        int $threadsCount = 0,
        int $postsCount = 0,
        int $membersCount = 0,
        string $latestMemberName = ''
    ) {
        $this->threadsCount = $threadsCount;
        $this->postsCount = $postsCount;
        $this->membersCount = $membersCount;
        $this->latestMemberName = $latestMemberName;
    }

    public function getThreadsCount(): int
    {
        return $this->threadsCount;
    }

    public function getPostsCount(): int
    {
        return $this->postsCount;
    }

    public function getMembersCount(): int
    {
        return $this->membersCount;
    }

    public function getLatestMemberName(): string
    {
        return $this->latestMemberName;
    }

    public function toArray(): array
    {
        return [
            'threads' => $this->threadsCount,
            'posts' => $this->postsCount,
            'members' => $this->membersCount,
            'latest_member' => $this->latestMemberName,
        ];
    }
}
