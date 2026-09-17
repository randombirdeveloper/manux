<?php

declare(strict_types=1);

namespace App\Plugins\Contracts;

interface ContentAccessGuardInterface
{
    public function checkAccess(int $userId, int $threadId): ?string;
}
