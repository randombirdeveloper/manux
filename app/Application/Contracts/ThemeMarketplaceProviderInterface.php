<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface ThemeMarketplaceProviderInterface
{
    public function isEnabled(): bool;

    public function getFeaturedThemes(): array;

    public function downloadThemePackage(string $slug): ?string;
}
