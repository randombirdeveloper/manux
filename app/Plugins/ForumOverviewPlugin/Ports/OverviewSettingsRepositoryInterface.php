<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Ports;

use App\Plugins\ForumOverviewPlugin\DTO\OverviewSettings;

interface OverviewSettingsRepositoryInterface
{
    public function get(string $tenantKey): OverviewSettings;

    public function save(string $tenantKey, OverviewSettings $settings): void;

    public function reset(string $tenantKey): void;
}
