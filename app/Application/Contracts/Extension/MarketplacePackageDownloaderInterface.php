<?php

declare(strict_types=1);

namespace App\Application\Contracts\Extension;

interface MarketplacePackageDownloaderInterface
{
    public function downloadPackage(string $artifactUrl, string $destinationPath): string;
}
