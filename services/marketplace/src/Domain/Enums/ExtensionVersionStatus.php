<?php

declare(strict_types=1);

namespace Marketplace\Domain\Enums;

enum ExtensionVersionStatus: string
{
    case PUBLISHED = 'published';
    case AWAITING_HUMAN_REVIEW = 'awaiting_human_review';
    case AUTOMATED_REJECTED = 'automated_rejected';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case YANKED = 'yanked';
}
