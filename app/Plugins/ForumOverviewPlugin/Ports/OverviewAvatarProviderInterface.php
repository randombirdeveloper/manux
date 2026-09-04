<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Ports;

interface OverviewAvatarProviderInterface
{
    public function getAvatar(int $userId, string $username, string $size = 'sm', ?string $photoUrl = null): string;

    public function getAvatarUrl(int $userId, string $username): ?string;
}
