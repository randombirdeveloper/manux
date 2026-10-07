<?php

declare(strict_types=1);

namespace App\Core\I18n;

use RuntimeException;

final class UniversalCollisionException extends RuntimeException
{
    public function __construct(string $key, string $featureA, string $featureB)
    {
        parent::__construct("Universal catalog key collision detected for '{$key}' between feature '{$featureA}' and feature '{$featureB}'.");
    }
}
