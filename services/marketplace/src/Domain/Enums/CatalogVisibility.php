<?php

declare(strict_types=1);

namespace Marketplace\Domain\Enums;

enum CatalogVisibility: string
{
    case PUBLIC = 'public';
    case PRIVATE = 'private';
    case UNLISTED = 'unlisted';
}
