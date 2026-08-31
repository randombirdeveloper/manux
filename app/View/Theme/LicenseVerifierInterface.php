<?php

declare(strict_types=1);

namespace App\View\Theme;

interface LicenseVerifierInterface
{
    public function verify(string $themeSlug, string $licenseKey): bool;
}
