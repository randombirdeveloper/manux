<?php

declare(strict_types=1);

namespace App\Plugins\SeasonHubPlugin\Domain\Entities;

final class UserWatchlistEntry
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $user_id = 0;
    public int $schedule_id = 0;
    public string $watch_status = 'watching';
    public ?int $score = null;
    public int $progress_episode = 0;
    public ?string $notes = null;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
