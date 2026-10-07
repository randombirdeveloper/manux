<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Shared\Application\Bus\QueryInterface;

class GetAvailableBadgesQuery implements QueryInterface
{
    public function __construct(
        public ?int $minReputation = null
    ) {
    }
}
