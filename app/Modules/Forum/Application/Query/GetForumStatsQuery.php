<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Query;

final class GetForumStatsQuery
{
    public function __construct(
        public readonly ?int $categoryId = null
    ) {
    }
}
