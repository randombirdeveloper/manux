<?php

declare(strict_types=1);

namespace Marketplace\Domain\Enums;

enum MarketplaceExtensionStatus: string
{
    case ACTIVE = 'active';
    case SUSPENDED = 'suspended';
    case ARCHIVED = 'archived';
}
