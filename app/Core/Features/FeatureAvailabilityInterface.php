<?php

declare(strict_types=1);

namespace App\Core\Features;

interface FeatureAvailabilityInterface
{
    public function isFeatureActive(string $id): bool;
}
