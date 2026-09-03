<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Entities;

final class DailyQuest
{
    public ?int $id = null;
    public string $name = '';
    public string $description = '';
    public string $criteria_json = '{}';
    public int $reward_points = 0;
    public bool $is_active = true;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
