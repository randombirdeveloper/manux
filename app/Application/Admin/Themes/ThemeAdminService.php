<?php

declare(strict_types=1);

namespace App\Application\Admin\Themes;

use App\View\ThemeManager;

final class ThemeAdminService
{
    public function __construct(
        private readonly ThemeManager $themeManager
    ) {
    }

    public function getThemes(): array
    {
        $rawThemes = $this->themeManager->getAvailableThemes();
        $themes = [];
        foreach ($rawThemes as $t) {
            $themes[] = [
                'id' => (string)($t['slug'] ?? $t['name'] ?? 'default'),
                'name' => (string)($t['name'] ?? 'Theme'),
                'author' => (string)($t['author'] ?? ''),
                'version' => (string)($t['version'] ?? '1.0.0'),
                'active' => !empty($t['is_active']),
            ];
        }

        return $themes;
    }

    public function activateTheme(string $themeId): void
    {
        $this->themeManager->setActiveTheme($themeId);
    }
}
