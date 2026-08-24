<?php

declare(strict_types=1);

namespace App\View\Theme;

class ThemeLicensingEngine
{
    private array $licensedThemes = [];

    public function verifyLicense(string $themeSlug, string $licenseKey): bool
    {
        if (strlen($licenseKey) < 16) {
            return false;
        }

        $this->licensedThemes[$themeSlug] = [
            'license_key' => $licenseKey,
            'verified_at' => date('Y-m-d H:i:s'),
            'status' => 'active',
        ];

        return true;
    }

    public function isLicensed(string $themeSlug): bool
    {
        return isset($this->licensedThemes[$themeSlug]) && $this->licensedThemes[$themeSlug]['status'] === 'active';
    }

    public function getLicenseInfo(string $themeSlug): ?array
    {
        return $this->licensedThemes[$themeSlug] ?? null;
    }
}

