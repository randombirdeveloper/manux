<?php

declare(strict_types=1);

namespace App\Application\Admin\Roles;

use App\Domain\ValueObjects\RoleBadgeDesign;

final class BadgeDesignParser
{
    public function parse(array $body, string $roleName): RoleBadgeDesign
    {
        $badgeText = trim((string)($body['badge_text'] ?? ($roleName !== '' ? mb_strtoupper($roleName, 'UTF-8') : '')));

        return new RoleBadgeDesign(
            text: $badgeText,
            bgColor: (string)($body['badge_bg_color'] ?? '#6366f1'),
            bgMode: (string)($body['badge_bg_mode'] ?? 'solid'),
            bgColorStart: (string)($body['badge_bg_color_start'] ?? '#4f46e5'),
            bgColorEnd: (string)($body['badge_bg_color_end'] ?? '#6366f1'),
            gradientAngle: (int)($body['badge_gradient_angle'] ?? 135),
            textColor: (string)($body['badge_text_color'] ?? '#ffffff'),
            borderColor: (string)($body['badge_border_color'] ?? '#818cf8'),
            borderWidth: (int)($body['badge_border_width'] ?? 1),
            borderStyle: (string)($body['badge_border_style'] ?? 'solid'),
            borderRadius: (int)($body['badge_border_radius'] ?? 9999),
            paddingX: (int)($body['badge_padding_x'] ?? 16),
            paddingY: (int)($body['badge_padding_y'] ?? 6),
            fontSize: (int)($body['badge_font_size'] ?? 12),
            letterSpacing: (int)($body['badge_letter_spacing'] ?? 1),
            icon: (string)($body['badge_icon'] ?? ''),
            iconPosX: (int)($body['badge_icon_pos_x'] ?? 0),
            iconPosY: (int)($body['badge_icon_pos_y'] ?? 0),
            watermarkText: (string)($body['badge_watermark'] ?? ''),
            watermarkOpacity: (float)($body['badge_watermark_opacity'] ?? 0.2),
            effect: (string)($body['badge_effect'] ?? 'none'),
            css: (string)($body['badge_css'] ?? 'bg-brand-600/15 text-brand-400 border-brand-600/30'),
            mode: (string)($body['badge_mode'] ?? 'designer'),
            rawHtml: (string)($body['badge_raw_html'] ?? '')
        );
    }
}
