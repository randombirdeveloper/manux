<?php

declare(strict_types=1);

namespace App\Plugins\SeasonHubPlugin\Domain\Entities;

final class AnimeAiringSchedule
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $season_id = 0;
    public int $media_id = 0;
    public string $title = '';
    public ?string $romaji_title = null;
    public string $broadcast_day = 'sunday';
    public string $broadcast_time = '00:00';
    public ?int $total_episodes = null;
    public int $current_episode = 0;
    public string $status = 'airing';
    public ?string $banner_url = null;
    public ?string $synopsis = null;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }

    public function isAiring(): bool
    {
        return $this->status === 'airing';
    }
}
