<?php

declare(strict_types=1);

namespace App\Plugins\Contracts;

interface NavigationContributorInterface
{
    public function contributeNavigation(string $section, array $items, array $context): array;
}
