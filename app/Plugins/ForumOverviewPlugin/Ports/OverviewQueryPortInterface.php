<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Ports;

use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSnapshot;

interface OverviewQueryPortInterface
{
    public function fetch(OverviewQuery $query): OverviewSnapshot;
}
