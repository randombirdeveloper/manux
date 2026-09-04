<?php

declare(strict_types=1);

namespace App\Core\Features;

enum FeatureType: string
{
    case MODULE = 'module';
    case PLUGIN = 'plugin';
}
