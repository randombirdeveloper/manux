<?php

declare(strict_types=1);

namespace App\View\Theme;

interface MarketplaceCatalogInterface
{
    public function isEnabled(): bool;

    public function getFeaturedThemes(): array;

    public function downloadThemePackage(string $slug): ?string;
}
