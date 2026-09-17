<?php

declare(strict_types=1);

namespace App\Services;

final class ProfileGradientPresets
{
    private const PRESETS = [
        'sunset_blaze' => [
            'name' => 'Sunset Blaze',
            'gradient' => 'linear-gradient(135deg, #eb1536 0%, #3b82f6 50%, #0f1117 100%)',
            'from' => '#eb1536',
            'to' => '#3b82f6',
        ],
        'ocean_depths' => [
            'name' => 'Ocean Depths',
            'gradient' => 'linear-gradient(135deg, #0369a1 0%, #0891b2 50%, #164e63 100%)',
            'from' => '#0369a1',
            'to' => '#164e63',
        ],
        'aurora_borealis' => [
            'name' => 'Aurora Borealis',
            'gradient' => 'linear-gradient(135deg, #06b6d4 0%, #8b5cf6 40%, #ec4899 100%)',
            'from' => '#06b6d4',
            'to' => '#ec4899',
        ],
        'midnight_purple' => [
            'name' => 'Midnight Purple',
            'gradient' => 'linear-gradient(135deg, #581c87 0%, #312e81 50%, #0f172a 100%)',
            'from' => '#581c87',
            'to' => '#0f172a',
        ],
        'emerald_forest' => [
            'name' => 'Emerald Forest',
            'gradient' => 'linear-gradient(135deg, #059669 0%, #14b8a6 50%, #134e4a 100%)',
            'from' => '#059669',
            'to' => '#134e4a',
        ],
        'rose_gold' => [
            'name' => 'Rose Gold',
            'gradient' => 'linear-gradient(135deg, #e11d48 0%, #f97316 40%, #92400e 100%)',
            'from' => '#e11d48',
            'to' => '#92400e',
        ],
        'cyber_neon' => [
            'name' => 'Cyber Neon',
            'gradient' => 'linear-gradient(135deg, #00ff88 0%, #0066ff 50%, #6600ff 100%)',
            'from' => '#00ff88',
            'to' => '#6600ff',
        ],
        'warm_sunset' => [
            'name' => 'Warm Sunset',
            'gradient' => 'linear-gradient(135deg, #f59e0b 0%, #ef4444 50%, #7c2d12 100%)',
            'from' => '#f59e0b',
            'to' => '#7c2d12',
        ],
        'frost_blue' => [
            'name' => 'Frost Blue',
            'gradient' => 'linear-gradient(135deg, #38bdf8 0%, #818cf8 50%, #1e1b4b 100%)',
            'from' => '#38bdf8',
            'to' => '#1e1b4b',
        ],
        'lava_flow' => [
            'name' => 'Lava Flow',
            'gradient' => 'linear-gradient(135deg, #dc2626 0%, #ea580c 40%, #451a03 100%)',
            'from' => '#dc2626',
            'to' => '#451a03',
        ],
        'tropical_vibes' => [
            'name' => 'Tropical Vibes',
            'gradient' => 'linear-gradient(135deg, #22c55e 0%, #06b6d4 50%, #0d9488 100%)',
            'from' => '#22c55e',
            'to' => '#0d9488',
        ],
        'cosmic_dust' => [
            'name' => 'Cosmic Dust',
            'gradient' => 'linear-gradient(135deg, #a855f7 0%, #ec4899 40%, #6d28d9 100%)',
            'from' => '#a855f7',
            'to' => '#6d28d9',
        ],
        'steel_gray' => [
            'name' => 'Steel Gray',
            'gradient' => 'linear-gradient(135deg, #6b7280 0%, #374151 50%, #111827 100%)',
            'from' => '#6b7280',
            'to' => '#111827',
        ],
        'cherry_blossom' => [
            'name' => 'Cherry Blossom',
            'gradient' => 'linear-gradient(135deg, #fb7185 0%, #f9a8d4 50%, #831843 100%)',
            'from' => '#fb7185',
            'to' => '#831843',
        ],
        'electric_storm' => [
            'name' => 'Electric Storm',
            'gradient' => 'linear-gradient(135deg, #3b82f6 0%, #8b5cf6 40%, #1e1b4b 100%)',
            'from' => '#3b82f6',
            'to' => '#1e1b4b',
        ],
        'golden_hour' => [
            'name' => 'Golden Hour',
            'gradient' => 'linear-gradient(135deg, #fbbf24 0%, #f97316 40%, #78350f 100%)',
            'from' => '#fbbf24',
            'to' => '#78350f',
        ],
        'dark_minimal' => [
            'name' => 'Dark Minimal',
            'gradient' => 'linear-gradient(135deg, #1e293b 0%, #0f172a 50%, #020617 100%)',
            'from' => '#1e293b',
            'to' => '#020617',
        ],
        'blood_moon' => [
            'name' => 'Blood Moon',
            'gradient' => 'linear-gradient(135deg, #991b1b 0%, #7f1d1d 50%, #450a0a 100%)',
            'from' => '#991b1b',
            'to' => '#450a0a',
        ],
    ];

    public static function all(): array
    {
        return self::PRESETS;
    }

    public static function has(string $key): bool
    {
        return isset(self::PRESETS[$key]);
    }

    public static function getCss(string $key): string
    {
        return self::PRESETS[$key]['gradient'] ?? self::PRESETS['sunset_blaze']['gradient'];
    }

    public static function defaultKey(): string
    {
        return 'sunset_blaze';
    }
}
