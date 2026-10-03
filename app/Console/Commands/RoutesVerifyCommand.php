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

final class RoutesVerifyCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null,
        private readonly ?RouteCatalog $catalog = null
    ) {
    }

    public function getName(): string
    {
        return 'routes:verify';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('cli.routes_verify_desc') ?? __('cli.routes_verify_desc');
    }

    public function execute(array $args): int
    {
        $catalog = $this->catalog ?? RouteCatalog::getDefaultInstance();
        $catalog->ensureLoaded();

        $driftErrors = [];

        $manifestPath = Path::base('routes.manifest.json');
        if (!file_exists($manifestPath)) {
            $driftErrors[] = $this->translator?->trans('cli.routes_missing_artifact', ['file' => 'routes.manifest.json'])
                ?? __('cli.routes_missing_artifact', ['file' => 'routes.manifest.json']);
        } else {
            $onDiskJson = json_decode((string)file_get_contents($manifestPath), true);
            $e2eExporter = new E2EManifestExporter();
            $inMemory = $e2eExporter->export($catalog);

            if (!is_array($onDiskJson) || ($onDiskJson['routes'] ?? []) !== ($inMemory['routes'] ?? [])) {
                $driftErrors[] = $this->translator?->trans('cli.routes_verify_drift_detected', ['file' => 'routes.manifest.json'])
                    ?? __('cli.routes_verify_drift_detected', ['file' => 'routes.manifest.json']);
            }
        }

        $openApiPath = Path::base('docs/openapi.yaml');
        if (!file_exists($openApiPath)) {
            $driftErrors[] = $this->translator?->trans('cli.routes_missing_artifact', ['file' => 'docs/openapi.yaml'])
                ?? __('cli.routes_missing_artifact', ['file' => 'docs/openapi.yaml']);
        } else {
            $onDiskYaml = (string)file_get_contents($openApiPath);
            $openApiExporter = new OpenApiExporter();
            $inMemoryYaml = $openApiExporter->toYaml($catalog);

            if (trim($onDiskYaml) !== trim($inMemoryYaml)) {
                $driftErrors[] = $this->translator?->trans('cli.routes_verify_drift_detected', ['file' => 'docs/openapi.yaml'])
                    ?? __('cli.routes_verify_drift_detected', ['file' => 'docs/openapi.yaml']);
            }
        }

        $matrixPath = Path::base('docs/permission-matrix.json');
        if (!file_exists($matrixPath)) {
            $driftErrors[] = $this->translator?->trans('cli.routes_missing_artifact', ['file' => 'docs/permission-matrix.json'])
                ?? __('cli.routes_missing_artifact', ['file' => 'docs/permission-matrix.json']);
        } else {
            $onDiskMatrix = json_decode((string)file_get_contents($matrixPath), true);
            $permissionExporter = new PermissionMatrixExporter();
            $inMemoryMatrix = $permissionExporter->export($catalog);

            if (
                !is_array($onDiskMatrix)
                || ($onDiskMatrix['permissions'] ?? []) !== ($inMemoryMatrix['permissions'] ?? [])
                || ($onDiskMatrix['unprotected_routes'] ?? []) !== ($inMemoryMatrix['unprotected_routes'] ?? [])
            ) {
                $driftErrors[] = $this->translator?->trans('cli.routes_verify_drift_detected', ['file' => 'docs/permission-matrix.json'])
                    ?? __('cli.routes_verify_drift_detected', ['file' => 'docs/permission-matrix.json']);
            }
        }

        if (!empty($driftErrors)) {
            foreach ($driftErrors as $error) {
                echo $error . PHP_EOL;
            }
            return 1;
        }

        $successMsg = $this->translator?->trans('cli.routes_verify_success') ?? __('cli.routes_verify_success');
        echo $successMsg . PHP_EOL;

        return 0;
    }
}
