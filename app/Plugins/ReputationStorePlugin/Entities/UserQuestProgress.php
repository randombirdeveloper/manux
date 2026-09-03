<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Entities;

final class UserQuestProgress
{
    public ?int $id = null;
    public int $user_id = 0;
    public int $quest_id = 0;
    public int $progress = 0;
    public ?string $completed_at = null;
    public ?string $rewarded_at = null;
    public string $date = '';
}
