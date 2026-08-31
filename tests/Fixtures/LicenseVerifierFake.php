<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\View\Theme\LicenseVerifierInterface;

final class LicenseVerifierFake implements LicenseVerifierInterface
{
    public function __construct(private readonly bool $result)
    {
    }

    public function verify(string $themeSlug, string $licenseKey): bool
    {
        return $this->result;
    }
}
