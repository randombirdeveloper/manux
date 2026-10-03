<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Domain;

enum ShieldAction: string
{
    case WARNING_CARD = 'warning_card';
    case BLUR_MASK = 'blur_mask';
    case AUTO_FLAG = 'auto_flag';
    case REJECT = 'reject';

    public function label(): string
    {
        return match ($this) {
            self::WARNING_CARD => (string)__('content_shield.action_warning_card'),
            self::BLUR_MASK => (string)__('content_shield.action_blur_mask'),
            self::AUTO_FLAG => (string)__('content_shield.action_auto_flag'),
            self::REJECT => (string)__('content_shield.action_reject'),
        };
    }
}
