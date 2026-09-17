<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum TierTemplateStatus: string
{
    case DRAFT = 'draft';
    case PENDING_APPROVAL = 'pending_approval';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => __('media.tier_template.status_draft'),
            self::PENDING_APPROVAL => __('media.tier_template.status_pending'),
            self::APPROVED => __('media.tier_template.status_approved'),
            self::REJECTED => __('media.tier_template.status_rejected'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
