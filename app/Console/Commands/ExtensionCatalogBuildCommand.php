<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Console\CommandInterface;
use App\I18n\Translator;
use Framework\Engine\ManifestDiscoveryService;

final class ExtensionCatalogBuildCommand implements CommandInterface
{
    private Translator $translator;
    private string $rootDir;

    public function __construct(Translator $translator, ?string $rootDir = null)
    {
        $this->translator = $translator;
        $this->rootDir = $rootDir ?? \App\Core\Path::base();
    }

    public function getName(): string
    {
        return 'extension:build-catalog';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.extension_catalog_desc');
    }

    public function execute(array $args): int
    {
        $sources = (new ExtensionSourceFactory($this->rootDir))->createSources($this->sourceDefinitions());
        $discovery = new ManifestDiscoveryService($sources);

        $entries = [];
        foreach ($discovery->discover() as $manifest) {
            $basePath = $manifest->getBasePath();
            foreach ($manifest->getResources()->getAssets() as $asset) {
                if (!is_array($asset) || !isset($asset['path']) || !is_string($asset['path'])) {
                    continue;
                }
                $fullPath = $basePath . '/' . ltrim($asset['path'], '/');
                if (is_file($fullPath)) {
                    $kind = in_array($asset['type'] ?? '', ['style', 'css'], true) ? 'css' : 'js';
                    $name = $manifest->getId() . '-' . $kind . '-' . pathinfo($asset['path'], PATHINFO_FILENAME);
                    $entries[$name] = $fullPath;
                }
            }
        }

        $targetDir = $this->rootDir . '/storage/framework/cache';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $catalog = [
            'version' => 1,
            'generated_at' => date('Y-m-d H:i:s'),
            'entries' => $entries,
        ];

        file_put_contents(
            $targetDir . '/extension-catalog.json',
            json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL
        );

        echo $this->translator->trans('cli.extension_catalog_success', ['count' => count($entries)]) . PHP_EOL;
        return 0;
    }

    private function sourceDefinitions(): array
    {
        return [
            'platform' => ['path' => 'extensions/platform', 'trusted' => true],
            'modules' => ['path' => 'app/Modules', 'trusted' => true],
            'plugins' => ['path' => 'app/Plugins', 'trusted' => true],
            'official' => ['path' => 'extensions/official', 'trusted' => true],
            'themes' => ['path' => 'themes', 'trusted' => true],
            'local' => ['path' => 'extensions/local', 'trusted' => false],
            'installed' => ['path' => 'extensions/installed', 'trusted' => false],
        ];
    }
}
