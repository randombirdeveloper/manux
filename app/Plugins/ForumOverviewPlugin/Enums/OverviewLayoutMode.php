<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Enums;

enum OverviewLayoutMode: string
{
    case Tabs = 'tabs';
    case Columns = 'columns';
}
