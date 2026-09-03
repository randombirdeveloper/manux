<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Application\Contracts\HttpClientInterface;

final class RemoteMarketplaceClient implements MarketplaceCatalogInterface
{
    private ThemeMarketplaceClient $client;

    public function __construct(
        ?string $repositoryUrl = null,
        ?HttpClientInterface $httpClient = null,
        ?bool $enabled = null
    ) {
        $this->client = new ThemeMarketplaceClient($repositoryUrl, $httpClient, $enabled);
    }

    public function isEnabled(): bool
    {
        return $this->client->isEnabled();
    }

    public function getFeaturedThemes(): array
    {
        return $this->client->getFeaturedThemes();
    }

    public function downloadThemePackage(string $slug): ?string
    {
        return $this->client->downloadThemePackage($slug);
    }
}
