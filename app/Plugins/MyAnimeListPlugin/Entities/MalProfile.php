<?php

declare(strict_types=1);

namespace App\Plugins\MyAnimeListPlugin\Entities;

class MalProfile
{
    public ?int $id = null;
    public int $user_id = 0;
    public string $mal_username = '';
    public int $anime_count = 0;
    public int $manga_count = 0;
    public float $mean_score = 0.0;
    public float $days_watched = 0.0;
    public ?string $stats_json = null;
    public ?string $favorites_json = null;
    public ?string $last_synced_at = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
