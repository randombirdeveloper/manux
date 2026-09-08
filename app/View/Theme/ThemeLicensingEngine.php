<?php

declare(strict_types=1);

namespace App\View\Theme;

class ThemeLicensingEngine
{
    private array $licensedThemes = [];
    private string $storagePath;
    private ?LicenseVerifierInterface $verifier;

    public function __construct(?string $storagePath = null, ?LicenseVerifierInterface $verifier = null)
    {
        $this->storagePath = $storagePath ?? (dirname(__DIR__, 3) . '/storage/cache/licenses.json');
        $this->verifier = $verifier;
        $this->loadPersistedLicenses();
    }

    public function verifyLicense(string $themeSlug, string $licenseKey): bool
    {
        $trimmedKey = trim($licenseKey);
        if ($trimmedKey === '') {
            return false;
        }

        if ($this->verifier === null || !$this->verifier->verify($themeSlug, $trimmedKey)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $gracePeriod = date('Y-m-d H:i:s', time() + (30 * 86400));

        $this->licensedThemes[$themeSlug] = [
            'license_key' => $trimmedKey,
            'verified_at' => $now,
            'grace_until' => $gracePeriod,
            'status' => 'active',
        ];

        $this->persistLicenses();
        return true;
    }

    public function isEnabled(): bool
    {
        return $this->verifier !== null;
    }

    public function isLicensed(string $themeSlug): bool
    {
        $info = $this->licensedThemes[$themeSlug] ?? null;
        if (!is_array($info)) {
            return false;
        }

        if (($info['status'] ?? '') !== 'active') {
            return false;
        }

        $graceUntil = (string)($info['grace_until'] ?? '');
        if ($graceUntil !== '' && strtotime($graceUntil) < time()) {
            return false;
        }

        return true;
    }

    public function revokeLicense(string $themeSlug): void
    {
        if (isset($this->licensedThemes[$themeSlug])) {
            $this->licensedThemes[$themeSlug]['status'] = 'revoked';
            $this->licensedThemes[$themeSlug]['revoked_at'] = date('Y-m-d H:i:s');
            $this->persistLicenses();
        }
    }

    public function getLicenseInfo(string $themeSlug): ?array
    {
        return $this->licensedThemes[$themeSlug] ?? null;
    }

    private function loadPersistedLicenses(): void
    {
        if (is_file($this->storagePath)) {
            $content = (string)file_get_contents($this->storagePath);
            $data = json_decode($content, true);
            if (is_array($data)) {
                $this->licensedThemes = $data;
            }
        }
    }

    private function persistLicenses(): void
    {
        $dir = dirname($this->storagePath);
        if (!is_dir($dir)) {
            try {
                mkdir($dir, 0755, true);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }

        try {
            file_put_contents($this->storagePath, (string)json_encode($this->licensedThemes, JSON_PRETTY_PRINT));
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }
    }
}
