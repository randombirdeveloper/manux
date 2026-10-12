<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Inventory\PluginDependencyAnalyzer;
use App\Console\CommandInterface;
use App\I18n\Translator;

final class InventoryPluginsCommand implements CommandInterface
{
    public function __construct(
        private readonly string $rootDir,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'inventory:plugins';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.inventory_plugins_desc') ?? __('debug.cli.inventory_plugins_desc');
    }

    public function execute(array $args): int
    {
        $title = $this->translator?->trans('debug.cli.inventory_plugins_title') ?? __('debug.cli.inventory_plugins_title');
        echo $title . PHP_EOL;

        $analyzer = new PluginDependencyAnalyzer($this->rootDir);
        $result = $analyzer->analyze();

        $totalCountMsg = $this->translator?->trans('debug.cli.total_plugins', ['count' => (string)$result['total_plugins']])
            ?? __('debug.cli.total_plugins', ['count' => (string)$result['total_plugins']]);
        echo $totalCountMsg . PHP_EOL;

        $exportPath = $this->rootDir . '/docs/inventory/plugin_dependency_graph.json';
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
