<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Path;
use App\Core\Routing\Export\E2EManifestExporter;
use App\Core\Routing\Export\OpenApiExporter;
use App\Core\Routing\Export\PermissionMatrixExporter;
use App\Core\Routing\RouteCatalog;
use App\I18n\Translator;

final class RoutesExportCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null,
        private readonly ?RouteCatalog $catalog = null
    ) {
    }

    public function getName(): string
    {
        return 'routes:export';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.routes_export_desc') ?? __('cli.routes_export_desc');
    }

    public function execute(array $args): int
    {
        $catalog = $this->catalog ?? RouteCatalog::getDefaultInstance();
        $catalog->ensureLoaded();

        $format = 'all';
        foreach ($args as $arg) {
            if (str_starts_with($arg, '--format=')) {
                $format = substr($arg, 9);
            }
        }

        $exportedFiles = [];

        if ($format === 'all' || $format === 'e2e') {
            $e2eExporter = new E2EManifestExporter();
            $e2eData = $e2eExporter->export($catalog);
            $manifestPath = Path::base('routes.manifest.json');
            $jsonContent = json_encode($e2eData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (file_put_contents($manifestPath, $jsonContent . PHP_EOL) === false) {
                echo ($this->translator?->trans('cli.routes_export_failed') ?? __('cli.routes_export_failed')) . PHP_EOL;
                return 1;
            }
            $exportedFiles[] = 'routes.manifest.json';
        }

        if ($format === 'all' || $format === 'openapi') {
            $openApiExporter = new OpenApiExporter();
            $yamlContent = $openApiExporter->toYaml($catalog);
            $yamlPath = Path::base('docs/openapi.yaml');
            $yamlDir = dirname($yamlPath);
            if (!is_dir($yamlDir)) {
                mkdir($yamlDir, 0777, true);
            }
            if (file_put_contents($yamlPath, $yamlContent) === false) {
                echo ($this->translator?->trans('cli.routes_export_failed') ?? __('cli.routes_export_failed')) . PHP_EOL;
                return 1;
            }
            $exportedFiles[] = 'docs/openapi.yaml';

            $publicJsonPath = Path::public('openapi.json');
            $publicDir = dirname($publicJsonPath);
            if (!is_dir($publicDir)) {
                mkdir($publicDir, 0777, true);
            }
            $openApiData = $openApiExporter->export($catalog);
            file_put_contents($publicJsonPath, json_encode($openApiData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
            $exportedFiles[] = 'public/openapi.json';
        }

        if ($format === 'all' || $format === 'permissions') {
            $permissionExporter = new PermissionMatrixExporter();
            $permissionData = $permissionExporter->export($catalog);
            $permissionPath = Path::base('docs/permission-matrix.json');
            $permissionDir = dirname($permissionPath);
            if (!is_dir($permissionDir)) {
                mkdir($permissionDir, 0777, true);
            }
            $permissionJson = json_encode($permissionData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (file_put_contents($permissionPath, $permissionJson . PHP_EOL) === false) {
                echo ($this->translator?->trans('cli.routes_export_failed') ?? __('cli.routes_export_failed')) . PHP_EOL;
                return 1;
            }
            $exportedFiles[] = 'docs/permission-matrix.json';
        }

        $msg = $this->translator?->trans('cli.routes_exported_all', ['files' => implode(', ', $exportedFiles)])
            ?? __('cli.routes_exported_all', ['files' => implode(', ', $exportedFiles)]);
        echo $msg . PHP_EOL;

        return 0;
    }
}
