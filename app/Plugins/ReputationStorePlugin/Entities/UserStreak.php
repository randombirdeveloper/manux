<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Entities;

final class UserStreak
{
    public ?int $id = null;
    public int $user_id = 0;
    public int $current_streak = 0;
    public int $longest_streak = 0;
    public string $last_activity_date = '';
}
