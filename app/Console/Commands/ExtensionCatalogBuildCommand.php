<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\I18n\Translator;
use Framework\Adapter\Source\LocalDirectoryExtensionSource;

final class ExtensionCatalogBuildCommand implements CommandInterface
{
    private Translator $translator;
    private ?string $rootDir;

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
        $source = new LocalDirectoryExtensionSource([
            $this->rootDir . '/app/Modules',
            $this->rootDir . '/app/Plugins',
            $this->rootDir . '/plugins',
        ]);

        $entries = [];
        foreach ($source->discover() as $manifest) {
            $basePath = $manifest->getBasePath();
            $resources = $manifest->getResources();
            $assets = $resources['assets'] ?? null;
            if (is_array($assets)) {
                if (isset($assets['js']) && is_array($assets['js'])) {
                    foreach ($assets['js'] as $relJs) {
                        $fullJs = $basePath . '/' . ltrim((string)$relJs, '/');
                        if (is_file($fullJs)) {
                            $name = $manifest->getId() . '-' . pathinfo((string)$relJs, PATHINFO_FILENAME);
                            $entries[$name] = $fullJs;
                        }
                    }
                }
                if (isset($assets['css']) && is_array($assets['css'])) {
                    foreach ($assets['css'] as $relCss) {
                        $fullCss = $basePath . '/' . ltrim((string)$relCss, '/');
                        if (is_file($fullCss)) {
                            $name = $manifest->getId() . '-' . pathinfo((string)$relCss, PATHINFO_FILENAME);
                            $entries[$name] = $fullCss;
                        }
                    }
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
}
