<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface ThemeSelectionRepositoryInterface
{
    public function selectTheme(string $themeId, ?string $themeSlug = null): void;
}
