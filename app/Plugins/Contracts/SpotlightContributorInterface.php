<?php

declare(strict_types=1);

namespace App\Plugins\Contracts;

interface SpotlightContributorInterface
{
    public function contributeSpotlightTools(array $tools, array $context): array;
}
