<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

class GetAvailableBadgesQuery
{
    public function __construct(
        public ?int $minReputation = null
    ) {}
}
