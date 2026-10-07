<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Contracts\ThemeMarketplaceProviderInterface;
use App\Exceptions\AppException;

final class ThemeMarketplaceClient implements ThemeMarketplaceProviderInterface, MarketplaceCatalogInterface
{
    private string $repositoryUrl;
    private HttpClientInterface $httpClient;
    private bool $enabled;

    public function __construct(
        ?string $repositoryUrl = null,
        ?HttpClientInterface $httpClient = null,
        ?bool $enabled = null
    ) {
        $this->repositoryUrl = rtrim($repositoryUrl ?? (string)($_ENV['THEME_MARKETPLACE_URL'] ?? ''), '/');
        $this->httpClient = $httpClient ?? app(HttpClientInterface::class);
        $this->enabled = $enabled ?? filter_var($_ENV['THEME_MARKETPLACE_ENABLED'] ?? false, FILTER_VALIDATE_BOOL);
    }

    public function isEnabled(): bool
    {
        return $this->enabled && $this->repositoryUrl !== '';
    }

    public function getRepositoryUrl(): string
    {
        return $this->repositoryUrl;
    }

    public function getFeaturedThemes(): array
    {
        $this->ensureEnabled();
        $response = $this->httpClient->request(
            'GET',
            $this->repositoryUrl . '/featured',
            ['Accept: application/json'],
            '',
            10
        );
        if (!$response->isSuccessful()) {
            throw new AppException(__('theme.marketplace_error'));
        }

        $payload = json_decode($response->body, true);
        $themes = is_array($payload) ? ($payload['themes'] ?? null) : null;
        if (!is_array($themes)) {
            throw new AppException(__('theme.marketplace_error'));
        }

        return array_values(array_filter($themes, static fn (mixed $theme): bool => is_array($theme) && isset($theme['slug'], $theme['name'], $theme['version'])));
    }

    public function downloadThemePackage(string $slug): ?string
    {
        $this->ensureEnabled();
        if (preg_match('/^[a-z0-9][a-z0-9-]{0,79}$/', $slug) !== 1) {
            return null;
        }

        $response = $this->httpClient->request(
            'GET',
            $this->repositoryUrl . '/themes/' . rawurlencode($slug) . '/download',
            ['Accept: application/zip'],
            '',
            30
        );
        if (!$response->isSuccessful() || !str_starts_with($response->body, "PK") || strlen($response->body) > 52428800) {
            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'theme-package-');
        if ($path === false || file_put_contents($path, $response->body, LOCK_EX) === false) {
            return null;
        }

        return $path;
    }

    private function ensureEnabled(): void
    {
        if (!$this->isEnabled()) {
            throw new AppException(__('theme.marketplace_disabled'));
        }
    }
}
