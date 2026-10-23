<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Core\Path;
use App\View\Theme\StyleLoader;
use Framework\Contracts\Extension\AssetContribution;
use Framework\Contracts\Extension\ContributionInstallerInterface;

final class AppAssetInstaller implements ContributionInstallerInterface
{
    private array $installedHandles = [];

    public function __construct(private readonly StyleLoader $loader)
    {
    }

    public function install(string $extensionId, array $contributions): void
    {
        $viteManifest = $this->loadViteManifest();
        foreach ($contributions as $contribution) {
            if (!$contribution instanceof AssetContribution) {
                continue;
            }
            $handle = $contribution->getHandle();
            $source = $this->resolveSource($contribution, $viteManifest);
            if ($source === null) {
                continue;
            }
            $isStyle = in_array($contribution->getType(), ['style', 'css'], true)
                || str_ends_with(strtolower($contribution->getPath()), '.css');
            $type = $isStyle ? 'css' : 'js';
            $attributes = $contribution->getAttributes();
            if ($type === 'js' && str_starts_with($source, '/build/') && !isset($attributes['type'])) {
                $attributes['type'] = 'module';
            }
            $inFooter = ($attributes['in_footer'] ?? true) !== false;
            unset($attributes['in_footer']);
            $this->loader->register($handle, $source, $type, $attributes, $inFooter);
            if (in_array($contribution->getScope(), ['all', 'global'], true)) {
                $this->loader->enqueue($handle);
            }
            $this->installedHandles[$extensionId][] = $handle;
        }
    }

    public function uninstall(string $extensionId): void
    {
        foreach ($this->installedHandles[$extensionId] ?? [] as $handle) {
            $this->loader->unregister($handle);
        }
        unset($this->installedHandles[$extensionId]);
    }

    private function loadViteManifest(): array
    {
        $path = Path::public('build/.vite/manifest.json');
        if (!is_file($path)) {
            return [];
        }
        $manifest = json_decode((string)file_get_contents($path), true);
        return is_array($manifest) ? $manifest : [];
    }

    private function resolveSource(AssetContribution $contribution, array $manifest): ?string
    {
        $kind = in_array($contribution->getType(), ['style', 'css'], true) ? 'css' : 'js';
        $basename = (string)pathinfo($contribution->getPath(), PATHINFO_FILENAME);
        $buildName = preg_replace(
            '/[^a-zA-Z0-9_-]/',
            '-',
            $contribution->getOwner() . '-' . $kind . '-' . $basename
        );
        $handleName = str_replace('.', '-', $contribution->getHandle());

        foreach ($manifest as $entry) {
            if (is_array($entry)
                && in_array($entry['name'] ?? null, [$buildName, $handleName], true)
                && isset($entry['file'])) {
                return '/build/' . ltrim((string)$entry['file'], '/');
            }
        }
        return str_starts_with($contribution->getPath(), '/') ? $contribution->getPath() : null;
    }
}
