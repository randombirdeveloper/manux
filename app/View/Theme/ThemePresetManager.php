<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\View\ThemeCustomizer;

class ThemePresetManager
{
    private ThemeCustomizer $customizer;

    public function __construct(?ThemeCustomizer $customizer = null)
    {
        $this->customizer = $customizer ?? new ThemeCustomizer();
    }

    public function getAvailablePresets(): array
    {
        return [
            'default_dark' => [
                'name' => __('theme.presets.default_dark'),
                'colors' => [
                    'primary' => '#0284c7',
                    'secondary' => '#6366f1',
                    'bg' => '#090d16',
                    'surface' => '#1e293b',
                    'text' => '#f8fafc',
                ],
            ],
            'default_light' => [
                'name' => __('theme.presets.default_light'),
                'colors' => [
                    'primary' => '#0284c7',
                    'secondary' => '#4f46e5',
                    'bg' => '#f8fafc',
                    'surface' => '#ffffff',
                    'text' => '#0f172a',
                ],
            ],
            'cyberpunk' => [
                'name' => __('theme.presets.cyberpunk'),
                'colors' => [
                    'primary' => '#ff007f',
                    'secondary' => '#00f0ff',
                    'bg' => '#0d0221',
                    'surface' => '#190a38',
                    'text' => '#00f0ff',
                ],
            ],
            'nord' => [
                'name' => __('theme.presets.nord'),
                'colors' => [
                    'primary' => '#88c0d0',
                    'secondary' => '#81a1c1',
                    'bg' => '#2e3440',
                    'surface' => '#3b4252',
                    'text' => '#eceff4',
                ],
            ],
            'emerald' => [
                'name' => __('theme.presets.emerald'),
                'colors' => [
                    'primary' => '#10b981',
                    'secondary' => '#059669',
                    'bg' => '#064e3b',
                    'surface' => '#047857',
                    'text' => '#ecfdf5',
                ],
            ],
        ];
    }

    public function applyPreset(string $themeName, string $presetKey): bool
    {
        $presets = $this->getAvailablePresets();
        if (!isset($presets[$presetKey])) {
            return false;
        }

        $preset = $presets[$presetKey];
        $this->customizer->saveBatch($themeName, [
            'colors' => $preset['colors'],
        ]);

        return true;
    }
}

