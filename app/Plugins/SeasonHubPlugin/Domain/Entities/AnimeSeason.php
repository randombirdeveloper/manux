<?php

declare(strict_types=1);

namespace App\Plugins\SeasonHubPlugin\Domain\Entities;

final class AnimeSeason
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $year = 2026;
    public string $season_name = 'spring';
    public string $title = '';
    public ?string $start_date = null;
    public ?string $end_date = null;
    public int $is_current = 0;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }

    public function isCurrent(): bool
    {
        return $this->is_current === 1;
    }

    public function getSeasonKey(): string
    {
        return $this->year . '-' . strtolower($this->season_name);
    }
}
