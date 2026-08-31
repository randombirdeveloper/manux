<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum RoleBadgePreset: string
{
    case BRAND_INDIGO = 'brand_indigo';
    case EMERALD_VIP = 'emerald_vip';
    case GOLDEN_CHAMPION = 'golden_champion';
    case CYBERPUNK_NEON = 'cyberpunk_neon';
    case CRIMSON_ROYAL = 'crimson_royal';
    case DARK_STEEL = 'dark_steel';
    case SUNSET_ORANGE = 'sunset_orange';

    public function label(): string
    {
        return match ($this) {
            self::BRAND_INDIGO => 'admin.modules.roles.presets.brand_indigo',
            self::EMERALD_VIP => 'admin.modules.roles.presets.emerald_vip',
            self::GOLDEN_CHAMPION => 'admin.modules.roles.presets.golden_champion',
            self::CYBERPUNK_NEON => 'admin.modules.roles.presets.cyberpunk_neon',
            self::CRIMSON_ROYAL => 'admin.modules.roles.presets.crimson_royal',
            self::DARK_STEEL => 'admin.modules.roles.presets.dark_steel',
            self::SUNSET_ORANGE => 'admin.modules.roles.presets.sunset_orange',
        };
    }

    public function styles(): array
    {
        return match ($this) {
            self::BRAND_INDIGO => [
                'bg_color' => 'linear-gradient(135deg, #4f46e5 0%, #6366f1 100%)',
                'text_color' => '#ffffff',
                'border_color' => '#818cf8',
                'border_width' => 1,
                'border_radius' => 9999,
                'effect' => 'none',
            ],
            self::EMERALD_VIP => [
                'bg_color' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)',
                'text_color' => '#ffffff',
                'border_color' => '#34d399',
                'border_width' => 1,
                'border_radius' => 9999,
                'effect' => 'shimmer',
            ],
            self::GOLDEN_CHAMPION => [
                'bg_color' => 'linear-gradient(135deg, #b45309 0%, #f59e0b 100%)',
                'text_color' => '#ffffff',
                'border_color' => '#fcd34d',
                'border_width' => 1,
                'border_radius' => 9999,
                'effect' => 'glow',
            ],
            self::CYBERPUNK_NEON => [
                'bg_color' => 'linear-gradient(135deg, #c026d3 0%, #7c3aed 100%)',
                'text_color' => '#ffffff',
                'border_color' => '#f0abfc',
                'border_width' => 2,
                'border_radius' => 8,
                'effect' => 'neon',
            ],
            self::CRIMSON_ROYAL => [
                'bg_color' => 'linear-gradient(135deg, #991b1b 0%, #dc2626 100%)',
                'text_color' => '#ffffff',
                'border_color' => '#fca5a5',
                'border_width' => 1,
                'border_radius' => 9999,
                'effect' => 'sparkle',
            ],
            self::DARK_STEEL => [
                'bg_color' => 'linear-gradient(135deg, #0f172a 0%, #1e293b 100%)',
                'text_color' => '#cbd5e1',
                'border_color' => '#475569',
                'border_width' => 1,
                'border_radius' => 6,
                'effect' => 'none',
            ],
            self::SUNSET_ORANGE => [
                'bg_color' => 'linear-gradient(135deg, #c2410c 0%, #ea580c 100%)',
                'text_color' => '#ffffff',
                'border_color' => '#fdba74',
                'border_width' => 1,
                'border_radius' => 9999,
                'effect' => 'shimmer',
            ],
        };
    }

    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $translated = function_exists('__') ? __($case->label()) : $case->name;
            $options[$case->value] = [
                'name' => $translated,
                'styles' => $case->styles(),
            ];
        }

        return $options;
    }
}
