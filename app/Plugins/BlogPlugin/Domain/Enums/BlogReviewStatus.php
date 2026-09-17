<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Enums;

enum BlogReviewStatus: string
{
    case DRAFT = 'draft';
    case REVIEW_PENDING = 'review_pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function isPending(): bool
    {
        return $this === self::REVIEW_PENDING;
    }

    public function isApproved(): bool
    {
        return $this === self::APPROVED;
    }
}
