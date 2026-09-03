<?php

declare(strict_types=1);

namespace App\View\Theme;

final class DisabledLicenseVerifier implements LicenseVerifierInterface
{
    public function verify(string $themeSlug, string $licenseKey): bool
    {
        return false;
    }
}
