<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Inventory\ApiEndpointAnalyzer;
use App\Console\CommandInterface;
use App\I18n\Translator;

final class InventoryRoutesCommand implements CommandInterface
{
    public function __construct(
        private readonly string $rootDir,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'inventory:routes';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.inventory_routes_desc') ?? __('debug.cli.inventory_routes_desc');
    }

    public function execute(array $args): int
    {
        $title = $this->translator?->trans('debug.cli.inventory_routes_title') ?? __('debug.cli.inventory_routes_title');
        echo $title . PHP_EOL;

        $manifestPath = $this->rootDir . '/routes.manifest.json';
        $analyzer = new ApiEndpointAnalyzer($manifestPath);
        $result = $analyzer->analyze();

        $totalMsg = $this->translator?->trans('debug.cli.total_routes', ['count' => (string)($result['total_routes'] ?? 0)])
            ?? __('debug.cli.total_routes', ['count' => (string)($result['total_routes'] ?? 0)]);
        echo $totalMsg . PHP_EOL;

        $exportPath = $this->rootDir . '/docs/inventory/api_endpoints_v1_v2_v3.json';
        $exportDir = dirname($exportPath);
        if (!is_dir($exportDir)) {
            mkdir($exportDir, 0755, true);
        }
        file_put_contents(
            $exportPath,
            json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL
        );

        if (in_array('--json', $args, true)) {
            echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
        }

        return 0;
    }
}
